{{-- What went wrong, above everything else on the page. --}}
<p role="alert" {{ $attributes->class('rounded-2xl border-2 border-destructive bg-card p-5 font-semibold') }}>{{ $slot }}</p>
