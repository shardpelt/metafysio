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
