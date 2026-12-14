@props([
    'column',
    'label',
    'sort' => null,
    'direction' => null,
    'align' => 'left',
])

@php
    $isActive = $sort === $column && in_array($direction, ['asc', 'desc'], true);
    $ariaSort = $isActive ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none';

    $query = request()->except(['page', 'sort', 'dir']);
    if (! $isActive) {
        $query['sort'] = $column;
        $query['dir'] = 'asc';
    } elseif ($direction === 'asc') {
        $query['sort'] = $column;
        $query['dir'] = 'desc';
    }

    $href = request()->url().($query !== [] ? '?'.http_build_query($query) : '');
    $alignClass = match ($align) {
        'right' => 'justify-end text-right',
        'center' => 'justify-center text-center',
        default => 'justify-start text-left',
    };
@endphp

<th scope="col" aria-sort="{{ $ariaSort }}" {{ $attributes }}>
    <a
        href="{{ $href }}"
        @class([
            'group inline-flex w-full items-center gap-1.5 rounded-md transition-colors hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
            $alignClass,
            'text-brand-700' => $isActive,
        ])
    >
        <span>{{ $label }}</span>
        @if ($isActive && $direction === 'asc')
            <x-lucide-arrow-up class="size-3.5 shrink-0 text-brand-700" aria-hidden="true" />
        @elseif ($isActive && $direction === 'desc')
            <x-lucide-arrow-down class="size-3.5 shrink-0 text-brand-700" aria-hidden="true" />
        @else
            <x-lucide-arrow-up-down class="size-3.5 shrink-0 text-slate-400 transition-colors group-hover:text-slate-600" aria-hidden="true" />
        @endif
    </a>
</th>
