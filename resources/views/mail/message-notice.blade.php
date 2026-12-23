<x-mail>
# New message

Someone wrote to the practice through the site.

<x-mail::button :url="route('practice.messages.index')">
Open {{ config('app.name') }}
</x-mail::button>
</x-mail>
