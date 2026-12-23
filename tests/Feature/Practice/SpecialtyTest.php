<?php

use App\Models\Content\Specialty;
use App\Models\Scheduling\Service;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAsStaff());

/**
 * @param  array<string, mixed>  $change
 * @return array<string, mixed>
 */
function specialtyForm(array $change = []): array
{
    return [...['name' => ['en' => 'Back & neck'], 'summary' => ['en' => 'We treat back pain.'], 'position' => 1], ...$change];
}

test('the list is in the order of the practice, also with what is hidden', function () {
    Specialty::factory()->create(['name' => ['en' => 'Second'], 'position' => 2]);
    Specialty::factory()->unpublished()->create(['name' => ['en' => 'First'], 'position' => 1]);

    $this->get(route('practice.specialties.index'))->assertInertia(fn (Assert $page) => $page
        ->component('practice/specialties/Index')
        ->where('specialties.0.name.en', 'First')
        ->where('specialties.1.name.en', 'Second'));
});

test('its address comes from its first name and never changes, because ads point to it', function () {
    $this->post(route('practice.specialties.store'), specialtyForm(['is_published' => 'on']))
        ->assertRedirect(route('practice.specialties.index'));

    $specialty = Specialty::sole();
    expect($specialty->slug)->toBe('back-and-neck');

    $this->put(route('practice.specialties.update', $specialty), specialtyForm(['name' => ['en' => 'Spine'], 'is_published' => 'on']));
    $this->get('/en/specialties/back-and-neck')->assertOk()->assertSee('Spine');

    $this->get(route('practice.specialties.edit', $specialty))->assertInertia(fn (Assert $page) => $page
        ->component('practice/specialties/Edit')
        ->where('addresses', [url('/en/specialties/back-and-neck'), url('/nl/specialties/back-and-neck'), url('/pap/specialties/back-and-neck')]));
});

test('two with the same name, or one without letters, still get an address of their own', function () {
    $slugs = collect(['Back & neck', 'Back & neck', '???'])
        ->map(fn (string $name) => Specialty::factory()->create(['name' => ['en' => $name]])->slug);

    expect($slugs->filter()->unique())->toHaveCount(3);
});

test('a mistake is refused', function (array $change, string $field) {
    $this->post(route('practice.specialties.store'), specialtyForm($change))->assertSessionHasErrors($field);

    expect(Specialty::count())->toBe(0);
})->with([
    'no name in the main language' => [['name' => ['nl' => 'Rug & nek']], 'name.en'],
    'no summary' => [['summary' => null], 'summary.en'],
    'a service that does not exist' => [['service_id' => '0197f1c2-0000-7000-8000-000000000000'], 'service_id'],
    'no place in the list' => [['position' => 0], 'position'],
]);

test('a new one offers the services and the last place', function () {
    Service::factory()->create();
    Specialty::factory()->create();

    $this->get(route('practice.specialties.create'))
        ->assertInertia(fn (Assert $page) => $page->has('services', 1)->where('position', 2));
});
