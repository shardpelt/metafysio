{{-- One question of the practice's own on the booking form. --}}
@props(['question'])

@php
    $name = "answers.{$question->key()}";
    $field = "answers[{$question->key()}]";
    $hint = $question->required ? null : __('You can skip this one.');
@endphp

@if ($question->kind === App\Enums\Scheduling\QuestionKind::YesNo)
    <fieldset @error($name) aria-describedby="{{ $name }}-error" @enderror>
        <legend class="font-semibold">{{ $question->text }}</legend>
        @if ($hint)
            <p class="text-muted-foreground">{{ $hint }}</p>
        @endif
        <div class="mt-1 flex gap-3">
            @foreach (['yes' => __('Yes'), 'no' => __('No')] as $value => $label)
                <label class="flex min-h-12 grow items-center gap-3 rounded-xl border border-muted-foreground bg-card px-4">
                    <input type="radio" name="{{ $field }}" value="{{ $value }}" @checked(old($name) === $value) @required($question->required) class="size-6 shrink-0 accent-foreground">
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
        :maxlength="$question->kind->length()"
        :required="$question->required"
        :rows="$question->kind === App\Enums\Scheduling\QuestionKind::Text ? 4 : null"
    />
@endif
