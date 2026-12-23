<x-site.layout :title="__('Your details').' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        @if (session('limited'))
            <x-site.notice class="mb-8">{{ __('Several appointments were made or moved just now. Please call or send a message, or try again in an hour.') }}</x-site.notice>
        @elseif ($errors->any())
            <x-site.notice class="mb-8">{{ $errors->first('website') ?: __('Not booked yet. Below it says what is missing or not right.') }}</x-site.notice>
        @endif

        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Your details') }}</h1>

        <x-site.appointment :$service :$practitioner :$start :minutes="$service->minutes" :price="$service->price" class="mt-6">
            <a href="{{ route('booking.services.show', ['service' => $service, 'practitioner' => $practitioner]) }}" class="mt-3 flex min-h-11 w-fit items-center font-medium text-teal-strong underline underline-offset-4">{{ __('Choose another time') }}</a>
            <p class="mt-2">
                @if ($deadline->isFuture())
                    {{ __('You can move or cancel it yourself until :moment.', ['moment' => App\Support\PracticeClock::words($deadline)]) }}
                @else
                    {{ __('This is soon, so moving or cancelling it goes by phone.') }}
                @endif
            </p>
        </x-site.appointment>

        <form method="post" action="{{ route('booking.appointments.store', $service) }}" class="mt-10 space-y-6">
            @csrf
            <input type="hidden" name="start" value="{{ request()->query('start') }}">
            <input type="hidden" name="practitioner" value="{{ $practitioner?->id }}">

            <h2 class="text-2xl font-black tracking-tight">{{ __('Who comes?') }}</h2>
            <x-site.field name="name" :label="__('First and last name')" autocomplete="name" maxlength="100" required />

            <fieldset>
                <legend class="font-semibold">{{ __('Date of birth') }}</legend>
                <div class="mt-1 grid grid-cols-[1fr_1fr_1.5fr] gap-3">
                    @foreach ([['birth_day', __('Day'), 'bday-day', 2], ['birth_month', __('Month'), 'bday-month', 2], ['birth_year', __('Year'), 'bday-year', 4]] as [$name, $label, $autocomplete, $length])
                        <label class="text-sm text-muted-foreground">
                            {{ $label }}
                            <input
                                name="{{ $name }}"
                                value="{{ old($name) }}"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="{{ $length }}"
                                autocomplete="{{ $autocomplete }}"
                                required
                                @error('date_of_birth') aria-invalid="true" aria-describedby="date_of_birth-error" @enderror
                                class="mt-1 block min-h-12 w-full rounded-xl border border-muted-foreground bg-card px-4 text-base text-foreground aria-invalid:border-2 aria-invalid:border-destructive"
                            >
                        </label>
                    @endforeach
                </div>
                <x-site.error name="date_of_birth" />
            </fieldset>

            {{-- The server knows from the date of birth whether this is needed, and then the page comes back with it open. --}}
            <details @if ($errors->has('guardian_*') || old('guardian_name')) open @endif class="rounded-2xl border bg-card">
                <summary class="cursor-pointer px-5 py-4 font-semibold">{{ __('Is this person under 18?') }}</summary>
                <div class="space-y-6 px-5 pb-6">
                    <p class="text-muted-foreground">{{ __('Then a parent or guardian has to agree.') }}</p>
                    <x-site.field name="guardian_name" :label="__('Name of the parent or guardian')" maxlength="100" />
                    <x-site.field name="guardian_phone" :label="__('Phone number of the parent or guardian')" type="tel" maxlength="30" />
                    <div>
                        <label class="flex min-h-11 items-center gap-3 font-semibold">
                            <input
                                type="checkbox"
                                name="guardian_agrees"
                                value="1"
                                @checked(old('guardian_agrees'))
                                @error('guardian_agrees') aria-invalid="true" aria-describedby="guardian_agrees-error" @enderror
                                class="size-6 shrink-0 accent-foreground"
                            >
                            {{ __('I am the parent or guardian and I agree.') }}
                        </label>
                        <x-site.error name="guardian_agrees" />
                    </div>
                </div>
            </details>

            <h2 class="pt-4 text-2xl font-black tracking-tight">{{ __('How do we reach you?') }}</h2>
            <x-site.field name="phone" :label="__('Phone number')" type="tel" autocomplete="tel" maxlength="30" required />
            <x-site.field name="email" :label="__('Email')" type="email" autocomplete="email" maxlength="200" required />

            @if ($service->questions->isNotEmpty())
                <h2 class="pt-4 text-2xl font-black tracking-tight">{{ __('About your visit') }}</h2>
                @foreach ($service->questions as $question)
                    <x-site.question :$question />
                @endforeach
            @endif

            <x-site.trap />

            <button class="min-h-14 w-full rounded-xl bg-linear-to-r from-teal to-mint px-6 text-lg font-semibold">{{ __('Book this time') }}</button>
        </form>

        <x-site.contact />
    </div>
</x-site.layout>
