<?php

use App\Models\Content\Text;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAsStaff());

test('the form shows what visitors see now', function () {
    Text::create(['key' => 'home.headline', 'value' => ['en' => 'Stand tall']]);

    $this->get(route('practice.texts.index'))
        ->assertInertia(fn (Assert $page) => $page->component('practice/texts/Index')->where('groups.0.key', 'home'));

    $this->get(route('practice.texts.edit', 'home'))->assertInertia(fn (Assert $page) => $page
        ->component('practice/texts/Edit')
        ->where('texts.0.name', 'headline')
        ->where('texts.0.value', ['en' => 'Stand tall', 'nl' => 'Beweeg voorbij', 'pap' => 'Move mas leu cu']));
});

test('a text of the practice replaces ours, in the language it was changed in', function () {
    $this->put(route('practice.texts.update', 'home'), [
        'headline' => ['en' => 'Stand tall', 'nl' => 'Beweeg voorbij'],
    ])->assertRedirect(route('practice.texts.index'));

    // What equals ours isn't stored: it follows when we improve ours.
    expect(Text::sole()->value->toArray())->toBe(['en' => 'Stand tall']);

    $this->get('/en')->assertSee('Stand tall')->assertDontSee('Move beyond');
    $this->get('/nl')->assertSee('Beweeg voorbij');
});

test('an emptied text gets ours back', function () {
    Text::create(['key' => 'home.headline', 'value' => ['en' => 'Stand tall', 'nl' => 'Sta rechtop']]);

    $this->put(route('practice.texts.update', 'home'), ['headline' => ['en' => '', 'nl' => 'Beweeg voorbij']]);

    expect(Text::count())->toBe(0);
    $this->get('/en')->assertSee('Move beyond');
});

test('a mistake is refused', function (array $change, string $field) {
    $this->put(route('practice.texts.update', 'home'), $change)->assertSessionHasErrors($field);

    expect(Text::count())->toBe(0);
})->with([
    'too long for its place' => [['headline' => ['en' => str_repeat('a', 31)]], 'headline.en'],
    'a language the site does not have' => [['headline' => ['xx' => '?']], 'headline'],
]);

test('a phone number needs its country code and is the same in every language', function () {
    $update = route('practice.texts.update', 'contact');

    $this->put($update, ['phone' => ['en' => '560 1234']])->assertSessionHasErrors('phone.en');
    $this->put($update, ['phone' => ['en' => '+31 (0)6 1234 5678']])->assertSessionHasErrors('phone.en');
    $this->put($update, ['phone' => ['nl' => '+297 560 1234']])->assertSessionHasErrors('phone');
    $this->put($update, ['phone' => ['en' => '+297 560 1234']])->assertSessionHasNoErrors();

    $this->get('/nl')->assertSee('+297 560 1234');
});

test('only the groups of the config exist', function (string $group) {
    $this->get("/practice/texts/{$group}/edit")->assertNotFound();
    $this->put("/practice/texts/{$group}", [])->assertNotFound();
})->with(['nothing', 'home.headline']);
