@props(['id', 'title'])

<section aria-labelledby="{{ $id }}" {{ $attributes->class('py-10 md:py-14') }}>
    <h2 id="{{ $id }}" class="text-3xl leading-none font-black tracking-tight text-balance uppercase md:text-4xl">{{ $title }}</h2>
    {{ $slot }}
</section>
