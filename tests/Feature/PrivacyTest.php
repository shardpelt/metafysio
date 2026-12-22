<?php

use App\Models\User;
use Illuminate\Database\QueryException;

test('a failed query keeps its values out of the error, which ends up in a log', function () {
    expect(fn () => User::query()->where('no_such_column', 'patient@example.com')->get())
        ->toThrow(fn (QueryException $e) => expect($e->getMessage())->not->toContain('patient@example.com'));
});
