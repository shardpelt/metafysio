<?php

namespace App\Actions\Contact;

use App\Mail\MessageNotice;
use App\Models\Contact\Message;
use App\Models\Content\Text;
use Illuminate\Support\Facades\Mail;

/**
 * Keeps what a visitor wrote and tells the practice that there is something to read.
 */
class ReceiveMessage
{
    /**
     * @param  array<string, string>  $message  name, reply_to and text
     */
    public function handle(array $message): void
    {
        Message::create($message);

        if (filled((string) Text::current()['contact.email'])) {
            Mail::queue(new MessageNotice);
        }
    }
}
