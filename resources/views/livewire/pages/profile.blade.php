<?php

use App\Exceptions\NotFoundException;
use App\Models\User;
use App\Services\Profile\Profiles;
use App\Services\Rfc\RfcThreads;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component {
    public const int PER_PAGE = 20;

    public string $login = '';

    /** "all" or "started" */
    #[Url(except: 'all')]
    public string $filter = 'all';

    public int $limit = self::PER_PAGE;

    public function mount(string $login): mixed
    {
        $user = app(Profiles::class)->find($login);
        // People always see their own page, even before it is public: it tells them what is missing
        $viewer = auth()->user();
        if ($user === null && $viewer instanceof User && mb_strtolower($viewer->name) === mb_strtolower($login)) {
            $user = $viewer;
        }
        if ($user === null) {
            throw new NotFoundException("No public profile for $login");
        }
        // One URL per profile, in the case of the GitHub username
        if ($user->name !== $login) {
            return $this->redirect($user->profileUrl());
        }
        $this->login = $login;

        return null;
    }

    public function loadMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    public function updatedFilter(): void
    {
        $this->limit = self::PER_PAGE;
    }

    public function rendering(View $view): void
    {
        $user = $this->user();
        $view->title(($user->githubName ?? $user->name) . ' - Externals');
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $user = $this->user();
        $profiles = app(Profiles::class);
        $emails = $user->verifiedEmails();
        $phpNetUsername = $user->phpNetUsername();

        // One more than shown, to know if there are more
        $threads = $profiles->threadsOf($emails, $this->filter === 'started', 0, $this->limit + 1);
        $hasMore = count($threads) > $this->limit;
        $threads = array_slice($threads, 0, $this->limit);
        $subjects = array_column(array_map(fn($thread) => ['number' => $thread->number, 'subject' => $thread->subject], $threads), 'subject', 'number');

        $counts = $profiles->countsOf($emails);
        $rfcs = $profiles->rfcsAuthoredBy($emails);
        $votes = $phpNetUsername !== null ? $profiles->officialVotesOf($phpNetUsername) : collect();

        return [
            'user' => $user,
            'isOwner' => auth()->id() === $user->id,
            'emails' => $emails,
            'phpNetUsername' => $phpNetUsername,
            'threads' => $threads,
            'hasMore' => $hasMore,
            'rfcLinks' => app(RfcThreads::class)->rfcLinksOfThreads($subjects),
            'counts' => $counts,
            'rfcs' => $rfcs,
            'votes' => $votes,
            // Other authors of an RFC: the person's own name is already on the page
            'ownNames' => array_filter([$user->githubName, $user->name]),
        ];
    }

    private function user(): User
    {
        return User::where('name', $this->login)->firstOrFail();
    }
}; ?>

@php($displayName = $user->githubName ?? $user->name)
<div class="mx-auto max-w-[70rem]">
    <header class="flex flex-col sm:flex-row gap-5 sm:items-start mb-8">
        <img src="https://avatars.githubusercontent.com/u/{{ $user->githubId }}?s=192&v=4" alt="" class="w-24 h-24 rounded-full border border-line bg-subtle shrink-0">
        <div class="min-w-0 flex-1">
            <h1 class="text-2xl sm:text-[2rem] leading-tight font-bold tracking-tight [overflow-wrap:anywhere]">{{ $displayName }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-sm">
                <a class="inline-flex items-center gap-1.5 text-ink-soft hover:text-accent" href="https://github.com/{{ $user->name }}">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.5 2 2 6.6 2 12.2c0 4.5 2.9 8.3 6.8 9.7.5.1.7-.2.7-.5v-1.8c-2.8.6-3.4-1.2-3.4-1.2-.5-1.2-1.1-1.5-1.1-1.5-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.6 2.4 1.1 2.9.8.1-.7.4-1.1.6-1.3-2.2-.3-4.6-1.1-4.6-5 0-1.1.4-2 1-2.7-.1-.3-.4-1.3.1-2.7 0 0 .8-.3 2.8 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.8-1 2.8-1 .5 1.4.2 2.4.1 2.7.6.7 1 1.6 1 2.7 0 3.9-2.4 4.7-4.6 5 .4.3.7.9.7 1.9v2.8c0 .3.2.6.7.5A10.1 10.1 0 0 0 22 12.2C22 6.6 17.5 2 12 2Z"/></svg>
                    <span><span class="sr-only">GitHub: </span>{{ $user->name }}</span>
                </a>
                @if($phpNetUsername)
                    <a class="text-ink-soft hover:text-accent" href="https://people.php.net/{{ $phpNetUsername }}">php.net/{{ $phpNetUsername }}</a>
                @endif
                @php($blog = $user->githubBlog ? (preg_match('#^https?://#i', $user->githubBlog) ? $user->githubBlog : 'https://' . $user->githubBlog) : null)
                @if($blog)
                    <a class="text-ink-soft hover:text-accent [overflow-wrap:anywhere]" href="{{ $blog }}" rel="nofollow ugc">{{ Str::of($blog)->after('://')->rtrim('/') }}</a>
                @endif
            </p>
            @if($user->githubBio)
                <p class="mt-3 max-w-2xl text-[15px] text-ink-soft whitespace-pre-line [overflow-wrap:anywhere]">{{ $user->githubBio }}</p>
            @endif
            @php($details = array_filter([$user->githubCompany, $user->githubLocation]))
            @if($details !== [])
                <p class="mt-3 text-sm text-muted">{{ implode(' · ', $details) }}</p>
            @endif
        </div>
    </header>

    @if($isOwner)
        @if($counts['messages'] === 0)
            {{-- Only the owner gets here: the page is a 404 for everyone else --}}
            <section class="card max-w-2xl px-5 sm:px-6 py-5" aria-labelledby="no-messages">
                <h2 id="no-messages" class="text-lg font-semibold">Your profile is not visible yet</h2>
                <p class="mt-2 text-[15px] text-ink-soft leading-relaxed">
                    It appears once a message on the mailing list comes from one of the email addresses verified on your GitHub account.
                </p>
                @if($emails !== [])
                    <p class="mt-3 text-[15px] text-ink-soft">None of these addresses has sent a message yet:</p>
                    <ul class="mt-2 space-y-1 font-mono text-sm text-ink-soft">
                        @foreach($emails as $email)
                            <li>{{ $email }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-[15px] text-warn">We don't have the addresses of your GitHub account yet: refreshing fetches them.</p>
                @endif
                <p class="mt-3 text-[15px] text-ink-soft leading-relaxed">
                    If you write to the list from another address (for example your php.net one), add it on <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="https://github.com/settings/emails">GitHub</a> and verify it, then refresh:
                </p>
                <form method="POST" action="{{ route('settings.github') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 h-9 px-3 rounded-md bg-accent text-on-accent text-sm font-medium hover:bg-accent-strong cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
                        Refresh from GitHub
                    </button>
                </form>
            </section>
        @elseif($user->profileHidden)
            <p role="note" class="mb-6 px-4 py-3 rounded-lg border border-warn/30 bg-warn-soft text-sm text-warn">
                Your profile is turned off: only you can see this page, and your name is not linked in the threads.
                <a class="underline underline-offset-2 font-medium" href="{{ route('settings') }}">Turn it on in the settings</a>.
            </p>
        @else
            <p class="-mt-4 mb-6 text-sm text-muted">This is your public profile. <a class="underline decoration-line-strong underline-offset-2 hover:text-ink" href="{{ route('settings') }}">Settings</a></p>
        @endif
    @endif

    @if($counts['messages'] > 0)
    <dl class="grid grid-cols-2 sm:grid-cols-4 card mb-8 overflow-hidden">
        @foreach([
            ['Messages', $counts['messages']],
            ['Threads started', $counts['started']],
            ['RFCs authored', $rfcs->count()],
            ['Official votes', $votes->count()],
        ] as [$label, $value])
            <div class="px-4 py-3 border-line {{ $loop->index % 2 === 1 ? 'border-l' : '' }} {{ $loop->index >= 2 ? 'border-t sm:border-t-0 sm:border-l' : '' }}">
                <dt class="label text-muted">{{ $label }}</dt>
                <dd class="mt-1 font-mono text-xl font-semibold text-ink">{{ number_format($value) }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-x-12 lg:items-start">
        <section aria-labelledby="activity" class="min-w-0 mb-8 lg:mb-0">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <h2 id="activity" class="text-lg font-semibold">On the mailing list</h2>
                <div class="inline-flex p-0.5 rounded-md bg-subtle text-sm" role="group" aria-label="Threads to show">
                    @foreach(['all' => ['All threads', $counts['threads']], 'started' => ['Started', $counts['started']]] as $key => [$label, $count])
                        <button type="button" wire:click="$set('filter', '{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                                class="px-2.5 py-1 rounded cursor-pointer {{ $filter === $key ? 'bg-raised text-ink font-medium shadow-sm' : 'text-ink-soft hover:text-ink' }}">
                            {{ $label }} <span class="font-mono text-xs text-muted">{{ $count }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <ol class="card overflow-hidden">
                @forelse($threads as $thread)
                    @php($rfc = ($rfcLinks[$thread->number] ?? null)?->primary)
                    <li wire:key="thread-{{ $thread->number }}" class="px-4 sm:px-5 py-3.5 border-b border-line last:border-b-0">
                        @if($rfc || $thread->started)
                            <div class="mb-1 flex flex-wrap items-center gap-2">
                                @if($rfc)
                                    <x-rfc-badge :status="$rfc->status" prefix="RFC" href="/rfc/{{ $rfc->slug }}" title="RFC: {{ $rfc->title }}" />
                                @endif
                                @if($thread->started)
                                    <span class="chip bg-accent-soft text-accent-strong">Started</span>
                                @endif
                            </div>
                        @endif
                        <a href="/message/{{ $thread->number }}" class="block font-semibold text-ink hover:text-accent [overflow-wrap:anywhere]">{{ $thread->subject }}</a>
                        @if($thread->excerpt !== '')
                            <a href="/message/{{ $thread->number }}#{{ $thread->lastNumber }}" class="mt-1.5 block text-sm text-ink-soft leading-relaxed hover:text-ink line-clamp-2 [overflow-wrap:anywhere]">“{{ $thread->excerpt }}”</a>
                        @endif
                        <p class="mt-2 font-mono text-xs text-muted">
                            {{ $thread->messageCount }} {{ Str::plural('message', $thread->messageCount) }} of {{ $thread->totalCount }}
                            · last <time datetime="{{ $thread->lastDate->toAtomString() }}" title="{{ $thread->lastDate->format('D, M j, Y \a\t H:i') }} UTC">{{ $thread->lastDate->format('M j, Y') }}</time>
                        </p>
                    </li>
                @empty
                    <li class="px-5 py-4 text-sm text-muted">No thread started.</li>
                @endforelse
            </ol>

            @if($hasMore)
                {{-- Loads the next page when it scrolls into view, or when clicked --}}
                <div wire:intersect="loadMore" class="mt-4 text-center">
                    <button type="button" wire:click="loadMore" wire:loading.attr="disabled"
                            class="h-9 px-4 rounded-md border border-line-strong bg-surface text-sm text-ink hover:border-accent-line cursor-pointer disabled:opacity-60">
                        <span wire:loading.remove wire:target="loadMore">More threads</span>
                        <span wire:loading wire:target="loadMore">Loading…</span>
                    </button>
                </div>
            @endif
        </section>

        <aside class="space-y-4">
            @if($rfcs->isNotEmpty())
                <section class="card overflow-hidden" aria-labelledby="rfcs">
                    <div class="flex items-baseline justify-between gap-2 px-4 py-2.5 border-b border-line">
                        <h2 id="rfcs" class="label text-ink-soft">RFCs authored</h2>
                        <span class="font-mono text-xs text-muted">{{ $rfcs->count() }}</span>
                    </div>
                    <ul>
                        @foreach($rfcs->take(8) as $rfc)
                            <x-profile-rfc :rfc="$rfc" :own-names="$ownNames" />
                        @endforeach
                    </ul>
                    @if($rfcs->count() > 8)
                        <details class="group/disclosure">
                            <summary class="list-none [&::-webkit-details-marker]:hidden flex items-center gap-2 px-4 py-2.5 border-t border-line cursor-pointer font-mono text-xs text-muted hover:text-ink hover:bg-subtle group-open/disclosure:hidden">
                                <x-chevron class="w-3 h-3" /> {{ $rfcs->count() - 8 }} more
                            </summary>
                            <ul class="border-t border-line">
                                @foreach($rfcs->skip(8) as $rfc)
                                    <x-profile-rfc :rfc="$rfc" :own-names="$ownNames" />
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </section>
            @endif

            @if($votes->isNotEmpty())
                <section class="card overflow-hidden" aria-labelledby="votes">
                    <div class="flex items-baseline justify-between gap-2 px-4 py-2.5 border-b border-line">
                        <h2 id="votes" class="label text-ink-soft">Official votes</h2>
                        <span class="text-xs text-muted">as a php-src voter</span>
                    </div>
                    <ul class="max-h-[26rem] overflow-y-auto">
                        @foreach($votes as $vote)
                            @php($choice = implode(', ', $vote->choices))
                            <li class="flex items-baseline gap-3 px-4 py-2 border-b border-line last:border-b-0">
                                <a href="{{ $vote->rfc->url() }}" class="min-w-0 flex-1 text-[13px] text-ink hover:text-accent truncate" title="{{ $vote->rfc->title }}">{{ $vote->rfc->title }}</a>
                                <span @class(['shrink-0 max-w-[7rem] truncate font-mono text-xs', 'text-pass' => $choice === 'Yes', 'text-fail' => $choice === 'No', 'text-ink-soft' => ! in_array($choice, ['Yes', 'No'], true)]) title="{{ $choice }}">{{ $choice }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <p class="px-1 text-xs text-muted leading-relaxed">
                Messages sent from the email addresses verified on {{ $user->name }}'s GitHub account.
            </p>
        </aside>
    </div>
    @endif
</div>
