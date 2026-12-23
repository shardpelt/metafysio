<?php

use App\Models\Intake\Questionnaire;
use App\Models\Scheduling\Service;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAsStaff());

test('a questionnaire is made, changed, and sent with a service', function () {
    $question = ['text' => ['en' => 'Since when does it hurt?'], 'kind' => 'line'];

    $this->post(route('practice.questionnaires.store'), ['name' => 'Shockwave', 'questions' => [$question]])->assertSessionHasNoErrors();
    $questionnaire = Questionnaire::sole();
    $this->put(route('practice.questionnaires.update', $questionnaire), ['name' => 'Shockwave', 'questions' => [$question, $question]])->assertSessionHasNoErrors();

    $this->post(route('practice.services.store'), [
        'name' => ['en' => 'Shockwave therapy'], 'minutes' => 30, 'practitioners' => [practitioner()->id], 'questionnaire_id' => $questionnaire->id,
    ])->assertSessionHasNoErrors();

    expect(Service::sole()->questionnaire->is($questionnaire))->toBeTrue();
    $this->get(route('practice.questionnaires.index'))->assertInertia(fn (Assert $page) => $page
        ->where('questionnaires.0.questions', 2)->where('questionnaires.0.services', ['Shockwave therapy']));
});

test('a questionnaire without questions, or with a mistake in one, is refused', function () {
    $this->post(route('practice.questionnaires.store'), ['name' => 'Shockwave'])->assertSessionHasErrors('questions');
    $this->post(route('practice.questionnaires.store'), ['name' => 'Shockwave', 'questions' => [['text' => ['en' => 'Where?'], 'kind' => 'choice']]])
        ->assertSessionHasErrors('questions.0.options.en');
});
