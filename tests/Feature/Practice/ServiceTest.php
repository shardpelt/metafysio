<?php

use App\Models\Scheduling\Service;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAsStaff());

test('the list shows every service, also the unpublished ones', function () {
    Service::factory()->create();
    Service::factory()->unpublished()->create();

    $this->get(route('practice.services.index'))
        ->assertInertia(fn (Assert $page) => $page->component('practice/services/Index')->has('services', 2));
});

test('a service can be added', function () {
    $this->post(route('practice.services.store'), [
        'name' => ['en' => 'First visit', 'nl' => 'Eerste afspraak'],
        'description' => ['en' => null, 'nl' => null],
        'minutes' => 45,
        'price' => '120.50',
        'is_published' => 'on',
        'practitioners' => [practitioner()->id],
    ])->assertRedirect(route('practice.services.index'));

    $service = Service::sole();

    expect($service->name->toArray())->toBe(['en' => 'First visit', 'nl' => 'Eerste afspraak'])
        ->and($service->description->toArray())->toBe([])
        ->and($service->price)->toBe('120.50')
        ->and($service->is_published)->toBeTrue()
        ->and($service->practitioners()->pluck('users.id')->all())->toBe([practitioner()->id]);
});

test('a service can be changed and taken off the site', function () {
    $service = Service::factory()->create();

    $this->get(route('practice.services.edit', $service))
        ->assertInertia(fn (Assert $page) => $page->component('practice/services/Edit')->where('service.id', $service->id)
            ->where('doneBy', [practitioner()->id])->has('practitioners', 1));

    // Without is_published: what a browser sends for a checkbox that is off.
    $this->put(route('practice.services.update', $service), ['name' => ['en' => 'Shockwave'], 'minutes' => 20, 'practitioners' => [practitioner()->id]])
        ->assertRedirect(route('practice.services.index'));

    expect((string) $service->refresh()->name)->toBe('Shockwave')
        ->and($service->is_published)->toBeFalse();
});

test('a mistake is refused', function (array $change, string $field) {
    $this->post(route('practice.services.store'), [...['name' => ['en' => 'First visit'], 'minutes' => 45, 'practitioners' => [practitioner()->id]], ...$change])
        ->assertSessionHasErrors($field);

    expect(Service::count())->toBe(0);
})->with([
    'no name in the main language' => [['name' => ['nl' => 'Eerste afspraak']], 'name.en'],
    'a language the site does not have' => [['name' => ['en' => 'First visit', 'xx' => '?']], 'name'],
    'no length' => [['minutes' => null], 'minutes'],
    'a negative price' => [['price' => '-1'], 'price'],
    'nobody who does it' => [['practitioners' => []], 'practitioners'],
    'someone who does not work here' => [['practitioners' => [0]], 'practitioners.0'],
]);

test('a service has questions of its own, and none when all are taken away', function () {
    $service = Service::factory()->create();
    $values = ['name' => ['en' => 'First visit'], 'minutes' => 45, 'practitioners' => [practitioner()->id]];
    $question = ['text' => ['en' => 'What can we help you with?'], 'kind' => 'text'];
    // What a browser sends for a ticked box.
    $required = [...$question, 'required' => 'on'];

    $this->put(route('practice.services.update', $service), [...$values, 'questions' => [$question, $required]])->assertSessionHasNoErrors();
    expect($service->fresh()->questions)->toHaveCount(2)->sequence(
        fn ($question) => $question->required->toBeFalse()->text->toArray()->toBe(['en' => 'What can we help you with?']),
        fn ($question) => $question->required->toBeTrue(),
    );

    $this->put(route('practice.services.update', $service), [...$values, 'questions' => array_fill(0, 6, $question)])->assertSessionHasErrors('questions');
    $this->put(route('practice.services.update', $service), [...$values, 'questions' => [['text' => ['nl' => 'Alleen Nederlands'], 'kind' => 'text']]])->assertSessionHasErrors('questions.0.text.en');

    $this->put(route('practice.services.update', $service), $values)->assertSessionHasNoErrors();
    expect($service->fresh()->questions)->toBeEmpty();
});

test('a question that nobody could answer is refused', function (array $questions, string $error) {
    $questions = array_map(fn (array $question) => ['text' => ['en' => 'Where does it hurt?'], ...$question], $questions);

    $this->post(route('practice.services.store'), [
        'name' => ['en' => 'First visit'], 'minutes' => 45, 'practitioners' => [practitioner()->id], 'questions' => $questions,
    ])->assertSessionHasErrors($error);
})->with([
    'nothing to choose from' => [[['kind' => 'choice']], 'questions.0.options.en'],
    'the same answer twice' => [[['kind' => 'choice', 'options' => ['en' => "Neck\nNeck"]]], 'questions.0.options.en'],
    'a translation with an answer less' => [[['kind' => 'choice', 'options' => ['en' => "Neck\nBack", 'nl' => 'Nek']]], 'questions.0.options.nl'],
    'a follow-up to nothing' => [[['kind' => 'line', 'when' => 'yes']], 'questions.0.when'],
    'a follow-up to an answer that is gone' => [[['kind' => 'choice', 'options' => ['en' => "Neck\nBack"]], ['kind' => 'line', 'when' => 'Knee']], 'questions.1.when'],
]);
