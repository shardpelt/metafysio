{{-- Whoever has the link can open this page, so it says nothing about who comes. --}}
<x-site.layout :title="__('Your appointment is booked').' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Your appointment is booked') }}</h1>
        <x-site.appointment
            :service="$appointment->service"
            :start="$appointment->starts_at"
            :minutes="$appointment->starts_at->diffInMinutes($appointment->ends_at)"
            :price="$appointment->price"
            class="mt-6"
        />
        <p class="mt-6 text-lg">{{ __('Can’t make it after all? Please call or send a message.') }}</p>

        <x-site.contact />
    </div>
</x-site.layout>
