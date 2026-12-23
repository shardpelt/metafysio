<?php

use App\Concerns\Audited;
use App\Http\Middleware\LogLook;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Symfony\Component\Finder\Finder;

test('every model that hides something about a person logs its changes', function () {
    $without = collect(Finder::create()->files()->in(app_path('Models'))->name('*.php'))
        ->map(fn (SplFileInfo $file) => 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()))
        ->reject(fn (string $class) => $class === User::class)
        ->filter(fn (string $class) => is_subclass_of($class, Model::class) && (new $class)->getHidden() !== [])
        ->reject(fn (string $class) => in_array(Audited::class, class_uses_recursive($class), true));

    expect($without->values()->all())->toBe([]);
});

test('every page about people logs who opens it', function () {
    $without = collect(Routes::getRoutes()->getRoutes())
        ->filter(fn (Route $route) => in_array('can:patients', $route->gatherMiddleware(), true) || $route->getName() === 'practice.today')
        ->reject(fn (Route $route) => in_array(LogLook::class, $route->gatherMiddleware(), true))
        ->map(fn (Route $route) => $route->getName());

    expect($without->values()->all())->toBe([]);
});
