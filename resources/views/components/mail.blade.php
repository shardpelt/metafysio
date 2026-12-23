{{-- The frame of every email: our name, the text, nothing from another host. --}}
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="route('home')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{ $slot }}

<x-slot:footer>
<x-mail::footer>
© {{ now()->year }} {{ config('app.name') }} · Aruba
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
