{{-- The one place that knows where Book goes. Until people can book here: WhatsApp, or else the phone.
     The message is neutral: we never fill in someone's complaint. --}}
@php
    $book = match (true) {
        filled($texts['contact.whatsapp']) => 'https://wa.me/'.Str::numbers($texts['contact.whatsapp']).'?text='.rawurlencode(__('Hello, I would like to make an appointment.')),
        filled($texts['contact.phone']) => 'tel:+'.Str::numbers($texts['contact.phone']),
        default => null,
    };
@endphp

@if ($book)
    <a href="{{ $book }}" {{ $attributes->class('min-h-12 items-center justify-center rounded-xl px-6 font-semibold') }}>{{ __('Book a session') }}</a>
@endif
