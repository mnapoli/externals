<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\GetOrCreateUser;
use App\Http\Controllers\Controller;
use App\Support\GithubProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as OAuthTwoUser;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GithubController extends Controller
{
    /**
     * Shown once, to accounts that predate the storage of emails, at the login that stores their address.
     * The footer of every page says the same thing permanently.
     */
    public const string EMAIL_STORED_MESSAGE = 'Externals now stores the email addresses of your GitHub account (%s). They are used to show your GitHub avatar next to the emails you send to the mailing list and to link them to your public profile (which you can turn off in the settings). They are never shared or sold.';

    public const string REFRESHED_MESSAGE = 'Your GitHub profile and addresses are up to date.';

    /**
     * GitHub redirects back to this same URL after authorization, so this
     * entry point handles both phases: sending the user to GitHub, and
     * processing the callback once GitHub returns with a `code`.
     */
    public function __invoke(Request $request): Response
    {
        if (! $request->has('code')) {
            if ($request->user()) {
                return redirect('/');
            }
            $this->rememberPageToReturnTo($request);

            return Socialite::driver('github')->redirect();
        }

        return $this->handleCallback($request);
    }

    /**
     * From the settings: goes through GitHub again to fetch the profile and the addresses, which are only
     * available with the token of the user. GitHub sends the user straight back, as the app is already authorized.
     */
    public function refresh(): Response
    {
        redirect()->setIntendedUrl(route('settings'));

        return Socialite::driver('github')->redirect();
    }

    /**
     * Handle the callback from GitHub after authorization.
     */
    private function handleCallback(Request $request): Response
    {
        try {
            $githubUser = Socialite::driver('github')->user();
        } catch (InvalidStateException) {
            return response()->view('auth.login-error', ['error' => 'Invalid state'], 400);
        } catch (Throwable $e) {
            return response()->view('auth.login-error', ['error' => $e->getMessage()], 400);
        }

        $emails = $this->emails($githubUser instanceof OAuthTwoUser ? $githubUser->token : null);
        $user = app(GetOrCreateUser::class)->handle(
            (string) $githubUser->getId(),
            (string) $githubUser->getNickname(),
            $emails['primary'] ?? $githubUser->getEmail(),
            $emails['verified'],
            $this->profile($githubUser),
        );
        $wasLoggedIn = $request->user()?->is($user) ?? false;
        // Read before Auth::login(), which saves the remember token and resets wasChanged()
        $emailJustStored = ! $user->wasRecentlyCreated && $user->wasChanged('email') && $user->getPrevious()['email'] === null;

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if ($emailJustStored) {
            $request->session()->flash('status', sprintf(self::EMAIL_STORED_MESSAGE, $user->email));
        } elseif ($wasLoggedIn) {
            $request->session()->flash('status', self::REFRESHED_MESSAGE);
        }

        return redirect()->intended('/');
    }

    /**
     * The public fields of the profile, null if GitHub did not send them.
     */
    private function profile(mixed $githubUser): ?GithubProfile
    {
        $raw = $githubUser instanceof OAuthTwoUser ? $githubUser->getRaw() : null;

        return is_array($raw) && $raw !== [] ? GithubProfile::fromApi($raw) : null;
    }

    /**
     * Back to the page where the guest clicked "Log in", voted or reacted, rather than the home page.
     */
    private function rememberPageToReturnTo(Request $request): void
    {
        $referer = (string) $request->headers->get('referer');
        $isSameSite = str_starts_with($referer, mb_rtrim($request->root(), '/') . '/');
        if ($isSameSite && ! str_starts_with($referer, route('login'))) {
            redirect()->setIntendedUrl($referer);
        }
    }

    /**
     * The verified addresses of the GitHub account: the one used on the mailing list is often not the primary one.
     *
     * @return array{primary: ?string, verified: list<string>} Empty if GitHub could not list them
     */
    private function emails(?string $token): array
    {
        $emails = ['primary' => null, 'verified' => []];
        if ($token === null || $token === '') {
            return $emails;
        }
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)->get('https://api.github.com/user/emails');
        } catch (Throwable) {
            return $emails;
        }
        if (! $response->successful() || ! is_array($response->json())) {
            return $emails;
        }

        foreach ($response->json() as $email) {
            if (is_array($email) && ($email['verified'] ?? false) === true && is_string($email['email'] ?? null)) {
                $emails['verified'][] = $email['email'];
                if (($email['primary'] ?? false) === true) {
                    $emails['primary'] = $email['email'];
                }
            }
        }

        return $emails;
    }
}
