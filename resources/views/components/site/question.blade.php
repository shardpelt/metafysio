{{-- One question of the practice's own. --}}
@props(['question'])
@use(App\Enums\Intake\QuestionKind)

@php
    $name = "answers.{$question->key()}";
    $field = "answers[{$question->key()}]";
    $hint = $question->required ? null : __('You can skip this one.');
    $several = $question->kind === QuestionKind::Choices;
    // A browser can't point at a field that it hides, so for a follow-up only the server says that it is missing.
    $required = $question->required && ! $question->above;
@endphp

@if ($question->answers())
    <fieldset @error($name) aria-describedby="{{ $name }}-error" @enderror>
        <legend class="font-semibold">{{ $question->text }}</legend>
        @if ($several || $hint)
            <p class="text-muted-foreground">{{ $several ? __('You can choose more than one.') : '' }} {{ $hint }}</p>
        @endif
        <div @class(['mt-1 gap-3', 'flex' => $question->kind === QuestionKind::YesNo, 'grid' => $question->kind !== QuestionKind::YesNo])>
            @foreach ($question->answers() as $value => $label)
                <label class="flex min-h-12 grow items-center gap-3 rounded-xl border border-muted-foreground bg-card px-4 py-2">
                    <input
                        type="{{ $several ? 'checkbox' : 'radio' }}"
                        name="{{ $field }}{{ $several ? '[]' : '' }}"
                        value="{{ $value }}"
                        @checked(in_array((string) $value, (array) old($name), true))
                        @required($required && ! $several)
                        class="size-6 shrink-0 accent-foreground"
                    >
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <x-site.error :$name />
    </fieldset>
@else
    <x-site.field
        :name="$field"
        :label="$question->text"
        :$hint
        :maxlength="App\Support\Question::LENGTHS[$question->kind->value]"
        :$required
        :rows="$question->kind === QuestionKind::Text ? 4 : null"
    />
@endif
