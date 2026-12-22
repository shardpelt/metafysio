<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('a failed query keeps its values out of the error, which ends up in a log', function () {
    expect(fn () => User::query()->where('no_such_column', 'patient@example.com')->get())
        ->toThrow(fn (QueryException $e) => expect($e->getMessage())->not->toContain('patient@example.com'));
});

test('nor does it contain a value that PostgreSQL could not read', function () {
    expect(fn () => DB::select('select ?::date', ['1990-15-01']))
        ->toThrow(fn (QueryException $e) => expect((string) $e)->toContain('out of range')->not->toContain('1990-15-01'));
});

test('nor does it contain the row that PostgreSQL refused', function (array $change) {
    User::factory()->create(['email' => 'taken@example.com']);

    // The whole chain is written to the log, so the first error is looked at too.
    expect(fn () => User::factory()->create(['name' => 'Zoe Example', ...$change]))
        ->toThrow(fn (QueryException $e) => expect((string) $e)->toContain('violates')
            ->not->toContain('Zoe Example')->not->toContain('taken@example.com'));
})->with([
    'something required is missing' => [['password' => null]],
    'something has to be unique' => [['email' => 'taken@example.com']],
]);
