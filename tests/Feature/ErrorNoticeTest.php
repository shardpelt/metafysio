<?php

use App\Models\Patients\Patient;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config(['practice.errors_to' => 'owner@example.com']);
    Route::get('broken', fn () => throw new RuntimeException('Zoe Made Up has a sore back'))->name('broken');
});

function sentMails(): array
{
    return Mail::getSymfonyTransport()->messages()->map(fn ($sent) => $sent->toString())->all();
}

test('the owner hears once where something went wrong, and nothing about a person', function () {
    $this->get('/broken?c=secret')->assertServerError();
    $this->get('/broken')->assertServerError();

    expect(sentMails())->toHaveCount(1)
        ->and(sentMails()[0])->toContain('To: owner@example.com', 'RuntimeException', 'tests/Feature/ErrorNoticeTest.php', 'Page: broken')
        ->not->toContain('Zoe', 'sore back', 'secret');
});

test('a page that is not there is no error', function () {
    $this->get('/en/not-there')->assertNotFound();

    expect(sentMails())->toBe([]);
});

test('bytes that are no text are refused, and are no error', function (string $bytes) {
    $form = ['name' => 'Made Up', 'reply_to' => '560 1234', 'text' => 'My back'];

    $this->post('/en/contact', [...$form, 'name' => $bytes])->assertBadRequest();
    $this->post('/en/contact', [...$form, 'extra' => [$bytes => 'x']])->assertBadRequest();
    $this->get('/en/contact?c='.rawurlencode($bytes))->assertBadRequest();

    expect(sentMails())->toBe([]);
})->with(['half a character' => "Ren\xC3", 'a zero byte' => "Re\0n"]);

test('nonsense in an address of the practice side is refused, and is no error', function (string $address) {
    $this->actingAsStaff()->get($address)->assertRedirect();

    expect(sentMails())->toBe([]);
})->with([
    'the log' => fn () => route('practice.audit.index', ['patient' => 'x']),
    'the calendar' => fn () => route('practice.calendar', ['date' => 'x']),
    'an appointment' => fn () => route('practice.appointments.create', ['from' => 'x']),
    'a patient' => fn () => route('practice.patients.create', ['appointment' => 'x']),
    'an episode' => fn () => route('practice.patients.episodes.create', [Patient::factory()->create(), 'appointment' => 'x']),
]);

test('a login, a passkey or an episode that can’t exist is not there, and is no error', function (string $method, string $address) {
    $this->actingAsStaff()->call($method, $address)->assertNotFound();

    expect(sentMails())->toBe([]);
})->with([
    'a word' => ['GET', '/practice/staff/x/edit'],
    'a number that is too long' => ['GET', '/practice/staff/99999999999999999999/edit'],
    'a login to change' => ['PUT', '/practice/staff/99999999999999999999'],
    'a passkey' => ['DELETE', '/user/passkeys/99999999999999999999'],
    'an episode' => ['GET', '/practice/episodes/x'],
]);

test('when the email can not be sent either, the visitor still gets the page that says so', function () {
    config(['app.debug' => false, 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

    $this->get('/broken')->assertServerError()->assertDontSee('Zoe');
});
