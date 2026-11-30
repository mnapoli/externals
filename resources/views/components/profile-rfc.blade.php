@props(['rfc', 'ownNames' => []])

{{-- An RFC on a profile page, with its other authors: the person's own name is already on the page --}}
@php($coAuthors = array_values(array_diff(array_filter(array_map('trim', explode(',', $rfc->authorNames()))), $ownNames)))
<li class="px-4 py-2.5 border-b border-line last:border-b-0">
    <a href="{{ $rfc->url() }}" class="block text-sm font-medium text-ink hover:text-accent [overflow-wrap:anywhere]">{{ $rfc->title }}</a>
    <div class="mt-1 flex items-center gap-2 min-w-0">
        <x-rfc-badge :status="$rfc->status" :php-version="$rfc->phpVersion" />
        @if($coAuthors !== [])
            <span class="text-xs text-muted truncate">with {{ implode(', ', $coAuthors) }}</span>
        @endif
    </div>
</li>
