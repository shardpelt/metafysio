<?php

use App\Support\Languages;
use Illuminate\Support\Facades\File;

/** @return list<string> every text a public page passes to __() */
function textsOfTheSite(): array
{
    return collect([...File::allFiles(resource_path('views/site')), ...File::allFiles(resource_path('views/components/site'))])
        ->flatMap(function (SplFileInfo $file) {
            preg_match_all("/__\(\s*'((?:[^'\\\\]|\\\\.)*)'/", File::get($file->getPathname()), $found);

            return array_map(stripslashes(...), $found[1]);
        })
        ->unique()->sort()->values()->all();
}

test('every text of the site is translated, and no translation is left over', function () {
    foreach (array_diff(Languages::codes(), [Languages::main()]) as $locale) {
        $translated = array_keys(File::json(lang_path("{$locale}.json")));
        sort($translated);

        expect($translated)->toBe(textsOfTheSite(), $locale);
    }
});
