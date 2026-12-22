<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Laravel\Fortify\Fortify;

/** A model like the ones that hold health data. */
function healthRecord(string $text): Model
{
    $record = new class extends Model
    {
        protected $casts = ['text' => 'encrypted'];
    };

    return $record->forceFill(['text' => $text]);
}

test('health data is encrypted with a key of its own, so APP_KEY cannot read it', function () {
    $record = healthRecord('Pain in the left knee');
    $stored = $record->getAttributes()['text'];

    expect($record->text)->toBe('Pain in the left knee')
        ->and($stored)->not->toContain('knee')
        ->and(fn () => Crypt::decryptString($stored))->toThrow(DecryptException::class);
});

test('without that key nothing is saved, and the error says what to do', function () {
    config(['practice.records_key' => null]);

    expect(fn () => healthRecord('Pain in the left knee'))->toThrow(RuntimeException::class, 'RECORDS_KEY is empty');
});

test('the second factor of staff is no health data and stays with APP_KEY', function () {
    expect(Crypt::decrypt(Fortify::currentEncrypter()->encrypt('secret')))->toBe('secret');
});
