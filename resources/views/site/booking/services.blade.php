<x-site.layout :title="__('Book a session').' · '.config('app.name')" :description="$texts['home.introduction']">
    <div class="mx-auto max-w-2xl px-5 pt-10">
        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Book a session') }}</h1>

        @if ($services->isEmpty())
            <p class="mt-4 text-lg">{{ __('You can’t book here right now. Please call or send a message.') }}</p>
        @else
            <p class="mt-4 text-lg text-muted-foreground">{{ __('What do you want to come for? You need no account.') }}</p>
            <ul class="mt-6 grid gap-3">
                @foreach ($services as $service)
                    <li>
                        <x-site.service :$service>
                            <a
                                href="{{ route('booking.services.show', $service) }}"
                                aria-label="{{ $service->name }}: {{ __('Choose a time') }}"
                                class="mt-5 flex min-h-12 items-center justify-center rounded-xl bg-primary px-6 font-semibold text-primary-foreground"
                            >{{ __('Choose a time') }}</a>
                        </x-site.service>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-site.contact />
    </div>
</x-site.layout>
