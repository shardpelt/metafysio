{{-- What is known, and nothing about what isn't. --}}
@props(['details'])

<dl>
    @foreach (array_filter($details, filled(...)) as $label => $value)
        <dt>{{ $label }}</dt>
        <dd>{{ $value }}</dd>
    @endforeach
</dl>
