{{-- Something to fill in, with what is wrong with it underneath. With rows it is a field for a longer text. --}}
@props(['name', 'label', 'hint' => null])

@php
    $field = $attributes->merge([
        'id' => $name,
        'name' => $name,
        'aria-invalid' => $errors->has($name) ? 'true' : null,
        'aria-describedby' => implode(' ', array_filter([$hint ? "{$name}-hint" : null, $errors->has($name) ? "{$name}-error" : null])) ?: null,
    ])->class('mt-1 block min-h-12 w-full rounded-xl border border-muted-foreground bg-card px-4 text-base aria-invalid:border-2 aria-invalid:border-destructive');
@endphp

<div>
    <label for="{{ $name }}" class="font-semibold">{{ $label }}</label>
    @if ($hint)
        <p id="{{ $name }}-hint" class="text-muted-foreground">{{ $hint }}</p>
    @endif
    @if ($attributes->has('rows'))
        <textarea {{ $field->class('py-3') }}>{{ old($name) }}</textarea>
    @else
        <input value="{{ old($name) }}" {{ $field->merge(['type' => 'text']) }}>
    @endif
    <x-site.error :$name />
</div>
