{{-- On a phone, what a visitor came for stays within reach of a thumb. --}}
@if (config('practice.booking.open') || filled($texts['contact.phone']) || filled($texts['contact.whatsapp']))
    <nav aria-label="{{ __('Contact') }}" class="fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] flex gap-2 rounded-2xl border bg-card p-2 shadow-xl md:hidden">
        @if (filled($texts['contact.phone']))
            <a href="tel:+{{ Str::numbers($texts['contact.phone']) }}" class="flex min-h-12 flex-1 items-center justify-center rounded-xl font-semibold">{{ __('Call') }}</a>
        @endif
        <x-site.book-button class="flex flex-2 bg-linear-to-r from-teal to-mint" />
    </nav>
@endif
