@props([
    'id',
    'name',
    'value' => '',
    'placeholder' => '',
    'field' => 'id_keu',
    'unitSelector' => '',
    'required' => false,
    'type' => 'text',
])

<div
    class="relative"
    data-siswa-suggest
    data-siswa-suggest-url="{{ route('siswa.suggest') }}"
    data-siswa-suggest-field="{{ $field }}"
    @if ($unitSelector !== '') data-siswa-suggest-unit="{{ $unitSelector }}" @endif
>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        autocomplete="off"
        @required($required)
        {{ $attributes->class(['form-input']) }}
        data-siswa-suggest-input
        role="combobox"
        aria-autocomplete="list"
        aria-expanded="false"
    >
    <ul
        class="siswa-suggest-list hidden"
        data-siswa-suggest-list
        role="listbox"
        hidden
    ></ul>
</div>
