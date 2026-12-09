@props([
    'column',
    'label',
    'sort',
    'dir',
    'routeName',
    'query' => [],
    'align' => 'left',
    'numeric' => false,
])

@php
    $active = $sort === $column;
    $nextDir = 'asc';

    if ($active) {
        $nextDir = $dir === 'asc' ? 'desc' : 'asc';
    } elseif ($numeric) {
        $nextDir = 'desc';
    }

    $url = route($routeName, array_merge($query, [
        'sort' => $column,
        'dir' => $nextDir,
    ]));

    $alignClass = match ($align) {
        'right' => 'justify-end text-right',
        'center' => 'justify-center text-center',
        default => 'justify-start text-left',
    };

    $ariaSort = $active ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
@endphp

<th {{ $attributes->class([$align === 'right' ? 'text-right' : ($align === 'center' ? 'text-center' : '')]) }} aria-sort="{{ $ariaSort }}">
    <a
        href="{{ $url }}"
        class="sort-th-link {{ $alignClass }} {{ $active ? 'is-active' : '' }}"
        title="Urutkan {{ $label }}"
    >
        <span>{{ $label }}</span>
        <span class="sort-th-icons" aria-hidden="true" data-sort-state="{{ $active ? $dir : 'none' }}">
            <svg class="sort-icon sort-icon-up" viewBox="0 0 12 12" fill="none">
                <path d="M6 2.5L9.5 7h-7L6 2.5Z" fill="currentColor"/>
            </svg>
            <svg class="sort-icon sort-icon-down" viewBox="0 0 12 12" fill="none">
                <path d="M6 9.5L2.5 5h7L6 9.5Z" fill="currentColor"/>
            </svg>
        </span>
    </a>
</th>
