<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Content\SaveTexts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\TextRequest;
use App\Models\Content\Text;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The loose texts of the site, one page per group of config/texts.php.
 */
class TextController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/texts/Index', [
            'groups' => array_map(fn (string $group) => [
                'key' => $group,
                'title' => Str::headline($group),
            ], array_keys(Text::editable())),
        ]);
    }

    public function edit(string $group): Response
    {
        $current = Text::current();

        return Inertia::render('practice/texts/Edit', [
            'group' => $group,
            'title' => Str::headline($group),
            'texts' => collect(Text::editable()[$group])->map(fn (array $text, string $name) => [
                'name' => $name,
                'label' => $text['label'],
                'max' => $text['max'],
                'multiline' => $text['multiline'] ?? false,
                'format' => $text['format'] ?? null,
                'value' => $current["{$group}.{$name}"],
            ])->values(),
        ]);
    }

    public function update(TextRequest $request, string $group, SaveTexts $save): RedirectResponse
    {
        $save->handle($group, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Texts saved.')]);

        return to_route('practice.texts.index');
    }
}
