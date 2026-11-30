<?php

use App\Actions\CastVote;
use App\Models\Email;
use App\Models\Vote;
use App\Services\Email\ThreadQuery;
use App\Services\Rfc\RfcThreads;
use App\Services\Rfc\ThreadRfcs;
use App\Support\Email\ThreadSummary;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component {
    /** Either "latest" or "top". */
    public string $mode = 'latest';

    #[Url]
    public int $page = 1;

    public function vote(int $number, int $value): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'));

            return;
        }
        if (! in_array($value, [1, -1], true)) {
            return;
        }

        $userId = (int) auth()->id();

        // Clicking the arrow that is already active removes the vote.
        $current = (int) (Vote::query()
            ->where('userId', $userId)
            ->where('emailNumber', $number)
            ->value('value') ?? 0);
        $newValue = $current === $value ? 0 : $value;

        app(CastVote::class)->handle($userId, $number, $newValue);
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $user = auth()->user();

        if ($this->mode === 'top') {
            $threads = app(ThreadQuery::class)->findTopThreads(1, $user);

            return [
                'threads' => $threads,
                'rfcs' => $this->rfcsOf($threads),
                'participants' => $this->participantsOf($threads),
                'pageCount' => 1,
            ];
        }

        $threadCount = Cache::remember(
            'stats.threadCount',
            now()->addMinutes(5),
            fn() => Email::where('isThreadRoot', true)->count(),
        );

        $pageCount = max(1, (int) ceil($threadCount / 20));
        // ?page= comes from the URL: no "Page -3 of 28", and no endless "Newer" links from an empty page
        $this->page = min(max(1, $this->page), $pageCount);
        $threads = app(ThreadQuery::class)->findLatestThreads($this->page, $user);

        return [
            'threads' => $threads,
            'rfcs' => $this->rfcsOf($threads),
            'participants' => $this->participantsOf($threads),
            'pageCount' => $pageCount,
        ];
    }

    /**
     * @param  ThreadSummary[]  $threads
     * @return array<int, list<\App\Support\Email\Participant>> Keyed by thread number
     */
    private function participantsOf(array $threads): array
    {
        return app(ThreadQuery::class)->participantsOf(array_values(array_map(fn(ThreadSummary $thread) => $thread->number, $threads)));
    }

    /**
     * @param  ThreadSummary[]  $threads
     * @return array<int, ThreadRfcs> Keyed by thread number
     */
    private function rfcsOf(array $threads): array
    {
        $subjects = [];
        foreach ($threads as $thread) {
            $subjects[$thread->number] = $thread->subject;
        }

        return app(RfcThreads::class)->rfcLinksOfThreads($subjects);
    }
}; ?>

<div class="thread-list">
    @if($threads === [])
        <p class="px-4 py-10 text-center text-muted card">
            @if($mode === 'top')
                No thread got upvotes in the last month. <a href="/" class="text-accent-strong underline underline-offset-2">Browse the latest threads</a>.
            @else
                No threads yet.
            @endif
        </p>
    @else
    <ol class="card overflow-hidden">
        @foreach($threads as $thread)
            @php($subject = \App\Support\Email\SubjectTags::parse($thread->subject))
            @php($primaryRfc = ($rfcs[$thread->number] ?? null)?->primary)
            {{-- "RFC" and "Discussion" would repeat the RFC badge --}}
            @php($tags = $primaryRfc === null ? $subject->tags : $subject->tagsExcept('RFC', 'Discussion'))
            @php($hasTags = $primaryRfc !== null || $tags !== [])
            {{-- Unread: never opened, or new messages since the last visit; the row's highlight is the only sign of it --}}
            @php($unread = auth()->check() && ! $thread->isRead)
            {{-- Titles line up on the left: the tags go to the right, above the date (below the title on phones) --}}
            <li wire:key="thread-{{ $thread->number }}"
                @class([
                    'grid grid-cols-[minmax(0,1fr)_auto] sm:grid-cols-[3rem_minmax(0,1fr)_auto] gap-x-3 sm:gap-x-4 gap-y-1.5 items-center px-3 sm:px-4 py-3.5 border-b border-line last:border-b-0',
                    'unread bg-highlight shadow-[inset_3px_0_0_var(--color-accent)] hover:bg-highlight-strong' => $unread,
                    'hover:bg-highlight' => ! $unread,
                ])>
                <x-thread-score :class="\Illuminate\Support\Arr::toCssClasses(['row-start-1 col-start-2 sm:col-start-1 sm:row-span-2', $hasTags ? 'row-span-3' : 'row-span-2'])"
                                :votes="$thread->votes" :user-vote="$thread->userVote"
                                up="vote({{ $thread->number }}, 1)" down="vote({{ $thread->number }}, -1)" />
                <a href="/message/{{ $thread->number }}"
                   class="row-start-1 col-start-1 sm:col-start-2 min-w-0 text-[15px] sm:text-base leading-snug font-medium {{ $thread->votes < -1 ? 'text-faint' : 'text-ink' }} hover:text-accent">
                    @if($unread)<span class="sr-only">Unread: </span>@endif{{ $subject->title }}
                </a>
                <div class="row-start-2 col-start-1 sm:col-start-2 min-w-0 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <x-participants :participants="$participants[$thread->number] ?? []" compact />
                    <span class="font-mono text-[11px] text-muted">{{ $thread->emailCount }} {{ Str::plural('message', $thread->emailCount) }}</span>
                    @if($thread->newCount > 0)
                        <a href="/message/{{ $thread->number }}#first-unread" class="font-mono text-[11px] font-semibold text-accent-strong hover:underline underline-offset-2" title="Go to the first new message">{{ $thread->newCount }} new</a>
                    @endif
                    <a href="/message/{{ $thread->number }}" class="sm:hidden font-mono text-[11px] text-muted hover:text-ink" title="Last message {{ $thread->lastUpdate->format('D, M j, Y \a\t H:i T') }}"><time datetime="{{ $thread->lastUpdate->toAtomString() }}">{{ $thread->lastUpdate->diffForHumans(short: true) }}</time></a>
                    @if($thread->votes < -1)<span class="text-[11px] text-muted">low score</span>@endif
                </div>
                @if($hasTags)
                    <div class="row-start-3 col-start-1 sm:row-start-1 sm:col-start-3 sm:justify-self-end flex flex-wrap gap-1.5">
                        @if($primaryRfc)
                            <x-rfc-badge :status="$primaryRfc->status" prefix="RFC" href="/rfc/{{ $primaryRfc->slug }}" title="RFC: {{ $primaryRfc->title }}" />
                        @endif
                        @foreach($tags as $tag)
                            <span class="chip bg-subtle text-ink-soft">{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif
                <a href="/message/{{ $thread->number }}" class="hidden sm:block row-start-2 col-start-3 justify-self-end font-mono text-xs text-muted hover:text-ink whitespace-nowrap" title="Last message {{ $thread->lastUpdate->format('D, M j, Y \a\t H:i T') }}"><time datetime="{{ $thread->lastUpdate->toAtomString() }}">{{ $thread->lastUpdate->diffForHumans() }}</time></a>
            </li>
        @endforeach
    </ol>
    @endif

    @if($mode === 'latest' && $pageCount > 1)
        <nav aria-label="Pagination" class="mt-4 flex flex-wrap items-center justify-between gap-3 font-mono text-[13px]">
            <span class="text-muted">Page {{ $page }} of {{ number_format($pageCount) }}</span>
            <div class="flex flex-wrap gap-1.5">
                @php($pageLinks = array_values(array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pageCount], fn(int $i) => $i >= 1 && $i <= $pageCount))))
                @if($page > 1)
                    <a href="/?page={{ $page - 1 }}" wire:click.prevent="$set('page', {{ $page - 1 }})" rel="prev"
                       class="px-3 py-2 rounded-md border border-line-strong bg-surface hover:border-accent-line">← Newer</a>
                @endif
                @foreach($pageLinks as $i => $pageLink)
                    @if($i > 0 && $pageLink > $pageLinks[$i - 1] + 1)
                        <span class="px-1 py-2 text-faint" aria-hidden="true">…</span>
                    @endif
                    @if($pageLink === $page)
                        <span aria-current="page" class="px-3 py-2 rounded-md border border-accent-line bg-accent-soft text-accent-strong font-semibold">{{ $pageLink }}</span>
                    @else
                        <a href="/?page={{ $pageLink }}" wire:click.prevent="$set('page', {{ $pageLink }})"
                           class="px-3 py-2 rounded-md border border-line-strong bg-surface hover:border-accent-line">{{ $pageLink }}</a>
                    @endif
                @endforeach
                @if($page < $pageCount)
                    <a href="/?page={{ $page + 1 }}" wire:click.prevent="$set('page', {{ $page + 1 }})" rel="next"
                       class="px-3 py-2 rounded-md border border-line-strong bg-surface hover:border-accent-line">Older →</a>
                @endif
            </div>
        </nav>
    @endif
</div>
