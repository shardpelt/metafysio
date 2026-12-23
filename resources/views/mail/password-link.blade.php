<x-mail>
# Choose a new password

Someone asked for this for your login at {{ config('app.name') }}. The link works for {{ config('auth.passwords.users.expire') }} minutes. If it wasn't you, you don't have to do anything.

<x-mail::button :url="route('password.reset', ['token' => $token, 'email' => $staff->email])">
Choose a password
</x-mail::button>
</x-mail>
