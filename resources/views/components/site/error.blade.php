@props(['name'])

@error($name)
    <p id="{{ $name }}-error" class="mt-1 font-medium text-destructive">{{ $message }}</p>
@enderror
