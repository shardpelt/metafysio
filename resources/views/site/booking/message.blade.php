<x-site.layout :title="__('Send a message').' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        @if (session('sent'))
            <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('We have your message') }}</h1>
            <p class="mt-4 text-lg">{{ __('We will call or email you back.') }}</p>
        @else
            @if (session('limited'))
                <x-site.notice class="mb-8">{{ __('Several messages were sent just now. Please call, or try again in an hour.') }}</x-site.notice>
            @elseif ($errors->any())
                <x-site.notice class="mb-8">{{ $errors->first('website') ?: __('Not sent yet. Below it says what is missing or not right.') }}</x-site.notice>
            @endif

            <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Send a message') }}</h1>
            <p class="mt-4 text-lg">{{ __('Write your question here, and we will call or email you back.') }}</p>

            <form method="post" action="{{ route('booking.messages.store') }}" class="mt-8 space-y-6">
                @csrf
                <x-site.field name="name" :label="__('Your name')" autocomplete="name" maxlength="100" required />
                <x-site.field name="reply_to" :label="__('Phone number or email')" autocomplete="email" maxlength="200" required />
                <x-site.field name="text" :label="__('Your message')" :hint="__('Keep it short. Medical details can wait until we speak.')" rows="6" maxlength="2000" required />
                <x-site.trap />

                <button class="min-h-14 w-full rounded-xl bg-linear-to-r from-teal to-mint px-6 text-lg font-semibold">{{ __('Send') }}</button>
            </form>
        @endif

        <x-site.contact />
    </div>
</x-site.layout>
