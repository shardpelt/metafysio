{{-- The one place that knows where Book goes: to the times of a service, or else the list of them. Until booking
     is open: WhatsApp, or else the phone. The message is neutral: we never fill in someone's complaint. --}}
@props(['service' => null])

@php
    $book = match (true) {
        config('practice.booking.open') => $service ? route('booking.services.show', $service) : route('booking.services.index'),
        filled($texts['contact.whatsapp']) => 'https://wa.me/'.Str::numbers($texts['contact.whatsapp']).'?text='.rawurlencode(__('Hello, I would like to make an appointment.')),
        filled($texts['contact.phone']) => 'tel:+'.Str::numbers($texts['contact.phone']),
        default => null,
    };
@endphp

@if ($book)
    <a href="{{ $book }}" {{ $attributes->class('min-h-12 items-center justify-center rounded-xl px-6 font-semibold') }}>{{ __('Book a session') }}</a>
@endif
