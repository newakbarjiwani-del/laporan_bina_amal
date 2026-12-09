@props([
    'id',
    'label' => 'Kelompokkan',
])

<label class="sr-only" for="{{ $id }}">{{ $label }}</label>
<select
    id="{{ $id }}"
    data-group-by
    {{ $attributes->class(['yayasan-select']) }}
>
    {{ $slot }}
</select>
