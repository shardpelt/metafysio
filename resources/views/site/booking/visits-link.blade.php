<x-site.layout :title="__('Your visits').' · '.config('app.name')">
    <div class="mx-auto max-w-2xl px-5 pt-10">
        @if (session('sent'))
            <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Look in your email') }}</h1>
            <p class="mt-4 text-lg">{{ __('If you booked with this address before, there is a link in your email now. It works for :minutes minutes.', ['minutes' => App\Support\VisitorLogin::MINUTES]) }}</p>
        @else
            @if (session('limited'))
                <x-site.notice class="mb-8">{{ __('Several links were asked for just now. Please call, or try again in an hour.') }}</x-site.notice>
            @elseif (session('expired'))
                <x-site.notice class="mb-8">{{ __('That link no longer works. You can ask for a new one here.') }}</x-site.notice>
            @elseif ($errors->has('website'))
                <x-site.notice class="mb-8">{{ $errors->first('website') }}</x-site.notice>
            @endif

            <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Your visits') }}</h1>
            <p class="mt-4 text-lg">{{ __('Fill in the email address you booked with. We send you a link to all your visits, so you need no password.') }}</p>

            <form method="post" action="{{ route('booking.visits.store') }}" class="mt-8 space-y-6">
                @csrf
                <x-site.field name="email" :label="__('Email')" type="email" autocomplete="email" maxlength="200" required />
                <x-site.trap />

                <button class="min-h-14 w-full rounded-xl bg-linear-to-r from-teal to-mint px-6 text-lg font-semibold">{{ __('Send me the link') }}</button>
            </form>
        @endif

        <x-site.contact />
    </div>
</x-site.layout>
