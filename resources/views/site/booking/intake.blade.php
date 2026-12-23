{{-- Whoever has the link can open this page, so it says nothing about who comes, or for what. --}}
<x-site.layout :title="__('A few questions before your visit').' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        @if ($errors->any())
            <x-site.notice class="mb-8">{{ __('Not sent yet. Below it says what is missing or not right.') }}</x-site.notice>
        @endif

        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('A few questions before your visit') }}</h1>
        <p class="mt-4 text-lg">{{ __('Your answers help us prepare. Only the people who treat you read them. You can send them once; tell us the rest at your visit.') }}</p>

        <form method="post" action="{{ $languages[app()->getLocale()] }}" class="mt-8 space-y-6">
            @csrf
            <x-site.questions :$questions />

            <button class="min-h-14 w-full rounded-xl bg-linear-to-r from-teal to-mint px-6 text-lg font-semibold">{{ __('Send my answers') }}</button>
        </form>

        <x-site.contact />
    </div>
</x-site.layout>
