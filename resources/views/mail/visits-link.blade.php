<x-mail>
# {{ __('The link to your visits') }}

{{ __('It works for :minutes minutes. If you did not ask for it, you don’t have to do anything.', ['minutes' => App\Support\VisitorLogin::MINUTES]) }}

<x-mail::button :url="route('booking.visits.login', ['locale' => app()->getLocale(), 'code' => $code])">
{{ __('See your visits') }}
</x-mail::button>
</x-mail>
