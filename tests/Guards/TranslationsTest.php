<?php

use App\Support\Languages;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

/** @return Collection<int, string> everything in the public pages, what their forms and small tools say, and the emails, that the pattern catches */
function findInSite(string $pattern): Collection
{
    return collect([resource_path('views/site'), resource_path('views/components/site'), resource_path('views/errors'), resource_path('views/mail'), app_path('Mail'), app_path('Support'), app_path('Http/Requests/Booking')])
        ->flatMap(fn (string $folder) => File::allFiles($folder))
        ->flatMap(function (SplFileInfo $file) use ($pattern) {
            preg_match_all($pattern, File::get($file->getPathname()), $found);

            return $found[1];
        })
        ->unique()->sort()->values();
}

test('every text of the site is translated, and no translation is left over', function () {
    $texts = findInSite("/__\(\s*'((?:[^'\\\\]|\\\\.)*)'/")
        ->map(stripslashes(...))
        ->concat(collect(config('texts'))->flatten(1)->pluck('default')->filter())
        ->unique()->sort()->values()->all();

    foreach (array_diff(Languages::codes(), [Languages::main()]) as $locale) {
        $translated = array_keys(File::json(lang_path("{$locale}.json")));
        sort($translated);

        expect($translated)->toBe($texts, $locale);
    }
});

test('every text the practice can edit is on a page, and the other way round', function () {
    $editable = collect(config('texts'))
        ->flatMap(fn (array $texts, string $group) => array_map(fn (string $name) => "{$group}.{$name}", array_keys($texts)))
        ->sort()->values()->all();

    expect(findInSite("/\\\$texts\['([^']+)'\]/")->all())->toBe($editable);
});
