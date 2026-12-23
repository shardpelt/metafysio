<x-mail>
# Your login for {{ config('app.name') }}

You can now log in to the practice. First choose a password: open the page below, fill in this email address, and we send you a link.

After that you turn on a second step, a code from an app on your phone.

<x-mail::button :url="route('password.request')">
Choose a password
</x-mail::button>
</x-mail>
