{{-- A line that the practice left empty isn't shown, and neither is the whole part when all are. --}}
@php
    $lines = array_filter([
        [__('Address'), $texts['contact.address'], null],
        [__('Opening hours'), $openingHours, null],
        [__('Phone'), $texts['contact.phone'], 'tel:+'.Str::numbers($texts['contact.phone'])],
        ['WhatsApp', $texts['contact.whatsapp'], 'https://wa.me/'.Str::numbers($texts['contact.whatsapp'])],
        [__('Email'), $texts['contact.email'], 'mailto:'.$texts['contact.email']],
    ], fn (array $line) => filled($line[1]));
    $form = config('practice.booking.open') && ! request()->routeIs('booking.messages.create');
@endphp

@if ($lines || $form)
    <x-site.section id="contact" :title="__('Contact')">
        <dl class="mt-6 flex flex-wrap gap-x-12 gap-y-6 rounded-2xl border bg-card p-6">
            @foreach ($lines as [$label, $text, $url])
                <div>
                    <dt class="font-semibold">{{ $label }}</dt>
                    <dd class="whitespace-pre-line text-muted-foreground">@if ($url)<a href="{{ $url }}" class="flex min-h-11 items-center font-medium text-teal-strong underline underline-offset-4">{{ $text }}</a>@else{{ $text }}@endif</dd>
                </div>
            @endforeach
            @if ($form)
                <a href="{{ route('booking.messages.create') }}" class="flex min-h-11 items-center font-medium text-teal-strong underline underline-offset-4">{{ __('Send a message') }}</a>
            @endif
        </dl>
    </x-site.section>
@endif
