<?php

use App\Models\User;
use App\Services\Profile\Profiles;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component {
    public bool $publicProfile = true;

    public function mount(): void
    {
        $this->publicProfile = ! $this->user()->profileHidden;
    }

    public function updatedPublicProfile(bool $value): void
    {
        $user = $this->user();
        $user->profileHidden = ! $value;
        $user->save();
    }

    public function rendering(View $view): void
    {
        $view->title('Settings - Externals');
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $user = $this->user();
        $emails = $user->verifiedEmails();

        return [
            'user' => $user,
            'emails' => $emails,
            'hasPosted' => app(Profiles::class)->countsOf($emails)['messages'] > 0,
        ];
    }

    private function user(): User
    {
        $user = auth()->user();
        assert($user instanceof User);

        return $user;
    }
}; ?>

<div class="mx-auto max-w-2xl space-y-6">
    <h1 class="text-2xl font-bold tracking-tight">Settings</h1>

    <section class="card overflow-hidden" aria-labelledby="profile">
        <div class="px-5 py-3 border-b border-line">
            <h2 id="profile" class="label text-ink-soft">Public profile</h2>
        </div>
        <div class="px-5 py-4 space-y-3">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" wire:model.live="publicProfile" class="mt-1 w-4 h-4 accent-accent cursor-pointer">
                <span>
                    <span class="block text-sm font-medium text-ink">Show my profile</span>
                    <span class="block text-sm text-muted">A page with your GitHub profile, the threads you wrote in, your RFCs and your official votes. Your name links to it in the threads. Your email addresses are never shown.</span>
                </span>
            </label>
            @if($publicProfile)
                <p class="pl-7 text-sm">
                    @if($hasPosted)
                        <a href="{{ $user->profileUrl() }}" class="font-mono text-accent-strong underline decoration-accent-line underline-offset-2 hover:text-accent">{{ Str::after($user->profileUrl(), '://') }}</a>
                    @else
                        <span class="text-muted">Your profile will appear once you have sent a message to the mailing list from one of the addresses below.</span>
                    @endif
                </p>
            @endif
        </div>
    </section>

    <section class="card overflow-hidden" aria-labelledby="github">
        <div class="px-5 py-3 border-b border-line">
            <h2 id="github" class="label text-ink-soft">GitHub account</h2>
        </div>
        <div class="px-5 py-4 space-y-4">
            <div class="flex items-center gap-3">
                <img src="https://avatars.githubusercontent.com/u/{{ $user->githubId }}?s=96&v=4" alt="" class="w-12 h-12 rounded-full border border-line bg-subtle">
                <div class="min-w-0">
                    <p class="font-medium text-ink">{{ $user->githubName ?? $user->name }}</p>
                    <p class="font-mono text-sm text-muted">{{ $user->name }}</p>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-medium text-ink">Verified email addresses</h3>
                <p class="mt-0.5 text-sm text-muted">Your messages to the mailing list are recognized when they come from one of these addresses. To add one, for example your php.net address, add and verify it on <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="https://github.com/settings/emails">GitHub</a>, then refresh.</p>
                @if($emails !== [])
                    <ul class="mt-2 space-y-1 font-mono text-sm text-ink-soft">
                        @foreach($emails as $email)
                            <li>{{ $email }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2 text-sm text-warn">None yet: refresh to fetch them.</p>
                @endif
            </div>

            <form method="POST" action="{{ route('settings.github') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 h-9 px-3 rounded-md border border-line-strong bg-surface text-sm text-ink hover:border-accent-line cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
                    Refresh from GitHub
                </button>
            </form>
        </div>
    </section>
</div>
