<?php

use App\Mail\MessageNotice;
use App\Models\Contact\Message;
use App\Models\Content\Text;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array<string, string> */
function question(array $changes = []): array
{
    return ['name' => 'Example Person', 'reply_to' => '560 1234', 'text' => 'My knee hurts. Can you help?', ...$changes];
}

test('a message is kept encrypted, and staff read it and remove it', function () {
    $this->get('/en/contact')->assertOk()->assertSee('Your message');
    $this->followingRedirects()->post('/en/contact', question())->assertOk()->assertSee('We have your message');

    $message = Message::sole();
    expect(DB::table('messages')->value('text'))->not->toContain('knee');

    $this->actingAsStaff()->get(route('practice.today'))->assertInertia(fn (Assert $page) => $page->where('messages', 1));
    $this->get(route('practice.messages.index'))->assertInertia(fn (Assert $page) => $page
        ->component('practice/messages/Index')
        ->has('messages', 1, fn (Assert $row) => $row
            ->where('id', $message->id)
            ->where('name', 'Example Person')
            ->where('reply_to', '560 1234')
            ->where('text', 'My knee hurts. Can you help?')
            ->has('moment')));

    $this->delete(route('practice.messages.destroy', $message))->assertRedirect(route('practice.messages.index'));
    expect(Message::count())->toBe(0);
});

test('the email to the practice says that there is a message, and nothing of what is in it', function () {
    Text::create(['key' => 'contact.email', 'value' => ['en' => 'practice@example.com']]);

    $this->post('/en/contact', question());

    $email = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($email->getTo()[0]->getAddress())->toBe('practice@example.com')
        ->and($email->getSubject())->toBe('New message')
        ->and($email->toString())->not->toContain('Example Person')->not->toContain('560 1234')->not->toContain('knee');
});

test('without an address of the practice the message is kept, and no email goes out', function () {
    Mail::fake();

    $this->post('/en/contact', question());

    expect(Message::count())->toBe(1);
    Mail::assertNotOutgoing(MessageNotice::class);
});

test('thirty an hour is the most for one internet line, also over IPv6, where it has endless addresses', function () {
    $send = fn (string $address, int $i) => $this->withServerVariables(['REMOTE_ADDR' => $address])
        ->post('/en/contact', question(['reply_to' => "person{$i}@example.com"]));

    foreach (range(1, 31) as $i) {
        // As far apart as the addresses of one line can be: only the first 48 bits are the same.
        $send($i % 2 ? "2001:db8::{$i}" : "2001:db8:0:ffff::{$i}", $i);
    }
    expect(Message::count())->toBe(30);

    // Another form has thirty of its own.
    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8::1'])->post('/en/visits', ['email' => 'person@example.com'])->assertSessionHas('sent');

    $send('2001:db8:1::1', 32);
    expect(Message::count())->toBe(31);
});

test('a form that is not right keeps what was typed and says what is wrong', function (array $changes, string $says) {
    $this->followingRedirects()->from('/en/contact')->post('/en/contact', question($changes))
        ->assertSee($says)->assertSee('My knee hurts');

    expect(Message::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'Fill in your name.'],
    'no way to answer' => [['reply_to' => 'call me'], 'Fill in a phone number or an email address'],
    'too long' => [['text' => 'My knee hurts'.str_repeat('a', 4000)], 'Write your message'],
    'a robot' => [['website' => 'https://example.com'], 'This did not work.'],
]);

test('tapping the button twice sends one message, and someone else’s limit is their own', function () {
    $this->post('/en/contact', question());
    $this->post('/en/contact', question())->assertSessionHas('sent');
    expect(Message::count())->toBe(1);

    foreach (range(1, 5) as $i) {
        $this->post('/en/contact', question(['text' => "Question {$i}"]));
    }
    expect(Message::count())->toBe(5);
    $this->post('/en/contact', question(['text' => 'One more']))->assertSessionHas('limited');
    $this->get('/en/contact')->assertSee('Several messages were sent just now.');

    $this->post('/en/contact', question(['reply_to' => 'person@example.com']))->assertSessionHas('sent');
    expect(Message::count())->toBe(6);
});

test('while booking is closed there is no form and no link to it', function () {
    $this->get('/en')->assertSee('/en/contact');

    config(['practice.booking.open' => false]);

    $this->get('/en')->assertDontSee('/en/contact');
    $this->get('/en/contact')->assertNotFound();
    $this->post('/en/contact', question())->assertNotFound();
});
