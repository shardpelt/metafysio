{{-- The practice's own questions, in a form. A follow-up appears when the answer it waits for is chosen, with CSS
     alone. A browser that can't do that shows it from the start, and the server drops what wasn't asked. --}}
@props(['questions'])

<style>
    @@supports selector(:has(a)) {
        @foreach ($questions->whereNotNull('above') as $question)
            #q-{{ $question->key() }} { display: none }
            form:has(#q-{{ $question->above->key() }} [value="{{ $question->trigger() }}"]:checked) #q-{{ $question->key() }} { display: block }
        @endforeach
    }
</style>

@foreach ($questions as $question)
    <div id="q-{{ $question->key() }}" @class(['border-l-4 border-teal pl-4' => $question->above])>
        <x-site.question :$question />
    </div>
@endforeach
