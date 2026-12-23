<?php

use Illuminate\Support\Facades\File;

test('the public site runs no script and loads nothing from another host', function () {
    $views = collect(['site', 'components', 'errors'])
        ->flatMap(fn (string $folder) => File::allFiles(resource_path("views/{$folder}")))
        ->map(fn (SplFileInfo $file) => $file->getPathname());

    // No script, only the data that search engines read: docs/adr/0002. No tracker, font or map from elsewhere, which would tell that company
    // who looks at a page about their complaint: docs/adr/0005.
    $offending = $views->filter(fn (string $view) => preg_match(
        '#<script(?! type="application/ld\+json">)|<iframe|\.(js|ts)[\'"]|<(link|img|source|video|object)\b[^>]*["\'](https?:)?//#i',
        File::get($view),
    ));

    expect($offending->values()->all())->toBe([]);
});
