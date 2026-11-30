@props(['participants', 'max' => 10, 'maxMobile' => 6, 'size' => 'w-[26px] h-[26px] text-[10px]', 'compact' => false])

{{-- Stacked faces of the people in a thread; beyond the limit, the last spot says how many more --}}
@php($count = count($participants))
@php($shown = $count > $max ? $max - 1 : $count)
@php($shownMobile = $count > $maxMobile ? $maxMobile - 1 : $count)
@php($size = $compact ? 'w-5 h-5 text-[8px]' : $size)
@php($stack = $compact ? '-ml-1 ring-[1.5px] ring-surface' : '-ml-1.5 ring-2 ring-surface')
<span {{ $attributes->merge(['class' => 'flex shrink-0 ' . ($compact ? 'pl-1' : 'pl-1.5')]) }}>
    @foreach(array_slice($participants, 0, $shown) as $i => $participant)
        <x-avatar :name="$participant->name" :url="$participant->avatarUrl" :size="$size"
                  :display="$i < $shownMobile ? 'inline-flex' : 'hidden sm:inline-flex'" :class="$stack"
                  title="{{ $participant->name }} · {{ $participant->messageCount }} {{ Str::plural('message', $participant->messageCount) }}" />
    @endforeach
    @if($count > $shownMobile)
        <span class="sm:hidden {{ $stack }} inline-flex items-center justify-center rounded-full bg-surface border border-line-strong font-mono font-semibold text-muted {{ $size }}">+{{ $count - $shownMobile }}</span>
    @endif
    @if($count > $shown)
        <span class="hidden sm:inline-flex {{ $stack }} items-center justify-center rounded-full bg-surface border border-line-strong font-mono font-semibold text-muted {{ $size }}">+{{ $count - $shown }}</span>
    @endif
    <span class="sr-only">{{ $count }} {{ Str::plural('participant', $count) }}</span>
</span>
