<?php

test('a page of the site may not run any script', function () {
    $policy = $this->get('/en')->assertOk()->headers->get('Content-Security-Policy');

    expect($policy)->toContain("default-src 'none'")->not->toContain('script-src');
});

test('a page for staff runs its own scripts and no others', function () {
    $response = $this->get('/login')->assertOk();

    preg_match("/script-src 'self' 'nonce-(\w+)'/", $response->headers->get('Content-Security-Policy'), $found);

    $response->assertSee('<script nonce="'.$found[1].'">', escape: false);
});

test('an error page has the headers too', function () {
    $this->get('/does-not-exist')
        ->assertNotFound()
        ->assertHeader('Content-Security-Policy')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('the page during an update has the headers too', function () {
    config(['app.maintenance' => ['driver' => 'cache', 'store' => 'array']]);
    app()->maintenanceMode()->activate([]);

    $this->get('/en')->assertServiceUnavailable()->assertHeader('Content-Security-Policy');
});

test('a browser that came over HTTPS stays on it', function () {
    $this->get('https://localhost/en')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    $this->get('http://localhost/en')->assertHeaderMissing('Strict-Transport-Security');
});
