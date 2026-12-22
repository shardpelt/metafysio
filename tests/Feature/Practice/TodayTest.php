<?php

use Inertia\Testing\AssertableInertia as Assert;

test('today is the day in Aruba, not in UTC', function () {
    $this->travelTo('2027-03-02 02:30:00 UTC');

    $this->actingAsStaff()
        ->get(route('practice.today'))
        ->assertInertia(fn (Assert $page) => $page->where('date', 'Monday 1 March'));
});
