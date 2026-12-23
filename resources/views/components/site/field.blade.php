{{-- Something to fill in, with what is wrong with it underneath. With rows it is a field for a longer text. --}}
@props(['name', 'label', 'hint' => null])

@php
    // "answers[x]" in the form is "answers.x" for the server.
    $key = str_replace(['[', ']'], ['.', ''], $name);
    // Only a form that was tampered with sends a list here.
    $typed = is_string(old($key)) ? old($key) : '';
    $field = $attributes->merge([
        'id' => $key,
        'name' => $name,
        'aria-invalid' => $errors->has($key) ? 'true' : null,
        'aria-describedby' => implode(' ', array_filter([$hint ? "{$key}-hint" : null, $errors->has($key) ? "{$key}-error" : null])) ?: null,
    ])->class('mt-1 block min-h-12 w-full rounded-xl border border-muted-foreground bg-card px-4 text-base aria-invalid:border-2 aria-invalid:border-destructive');
@endphp

<div>
    <label for="{{ $key }}" class="font-semibold">{{ $label }}</label>
    @if ($hint)
        <p id="{{ $key }}-hint" class="text-muted-foreground">{{ $hint }}</p>
    @endif
    @if ($attributes->get('rows'))
        <textarea {{ $field->class('py-3') }}>{{ $typed }}</textarea>
    @else
        <input value="{{ $typed }}" {{ $field->merge(['type' => 'text']) }}>
    @endif
    <x-site.error :name="$key" />
</div>
