<?php

use Symfony\Component\Yaml\Yaml;

test('the database, Redis and the emails of a developer can only be reached from their own machine', function () {
    // Laravel Sail writes them open to the whole network, and does so again for a service that is added later.
    $open = collect(Yaml::parseFile(base_path('compose.yaml'))['services'])
        ->except('laravel.test')
        ->flatMap(fn (array $service) => $service['ports'] ?? [])
        ->reject(fn (string $port) => str_starts_with($port, '127.0.0.1:'));

    expect($open->values()->all())->toBe([]);
});
