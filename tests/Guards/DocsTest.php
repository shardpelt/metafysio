<?php

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

/** @return array<string, string> path from the root => text, for every document of the project */
function projectDocs(): array
{
    $files = Finder::create()->files()->name('*.md')->in(base_path())->ignoreDotFiles(false)
        ->exclude(['vendor', 'node_modules', 'storage', '.git']);

    return collect($files)
        ->mapWithKeys(fn (SplFileInfo $file) => [str_replace(base_path().'/', '', $file->getPathname()) => File::get($file->getPathname())])
        ->all();
}

test('every document in docs/ is on the map', function () {
    $map = File::get(base_path('docs/README.md'));

    $missing = collect(projectDocs())->keys()
        ->filter(fn (string $path) => str_starts_with($path, 'docs/') && $path !== 'docs/README.md')
        // The decisions are listed as one folder.
        ->reject(fn (string $path) => str_starts_with($path, 'docs/adr/'))
        ->reject(fn (string $path) => str_contains($map, '('.substr($path, strlen('docs/')).')'));

    expect($missing->values()->all())->toBe([]);
});

test('every link between documents works', function () {
    $broken = [];

    foreach (projectDocs() as $path => $text) {
        // Code blocks and `code` can show a link as an example.
        $text = preg_replace(['/^```.*?^```/ms', '/`[^`\n]*`/'], '', $text);
        preg_match_all('/\]\(([^)\s]+)\)/', $text, $links);

        foreach ($links[1] as $link) {
            [$target, $heading] = [...explode('#', $link, 2), null];

            if (preg_match('/^(https?|mailto):/', $link)) {
                continue;
            }

            $file = $target === '' ? base_path($path) : dirname(base_path($path)).'/'.$target;

            if (! file_exists($file) || ($heading !== null && ! hasHeading($file, $heading))) {
                $broken[] = "{$path}: {$link}";
            }
        }
    }

    expect($broken)->toBe([]);
});

/** Whether a document has a heading that GitHub gives this anchor. */
function hasHeading(string $file, string $anchor): bool
{
    preg_match_all('/^#+ (.+)$/m', File::get($file), $headings);

    return collect($headings[1])
        ->map(fn (string $heading) => str_replace(' ', '-', preg_replace('/[^\w\- ]/u', '', mb_strtolower($heading))))
        ->contains($anchor);
}
