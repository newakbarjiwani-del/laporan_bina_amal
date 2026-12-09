@props([
    'id' => null,
])

<select
    @if ($id) id="{{ $id }}" @endif
    {{ $attributes->class(['yayasan-select']) }}
>
    {{ $slot }}
</select>
