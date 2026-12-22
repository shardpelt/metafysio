{{-- One line to fill in, with what is wrong with it underneath. --}}
@props(['name', 'label'])

<div>
    <label for="{{ $name }}" class="font-semibold">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        value="{{ old($name) }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->merge(['type' => 'text'])->class('mt-1 block min-h-12 w-full rounded-xl border border-muted-foreground bg-card px-4 text-base aria-invalid:border-2 aria-invalid:border-destructive') }}
    >
    <x-site.error :$name />
</div>
