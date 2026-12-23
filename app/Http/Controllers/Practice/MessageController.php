<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Models\Contact\Message;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/messages/Index', [
            'messages' => Message::query()->listed()->get()->map(fn (Message $message) => [
                'id' => $message->id,
                'moment' => PracticeClock::words($message->created_at),
                'name' => $message->name,
                'reply_to' => $message->reply_to,
                'text' => $message->text,
            ]),
        ]);
    }

    public function destroy(Message $message): RedirectResponse
    {
        $message->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Message removed.')]);

        return to_route('practice.messages.index');
    }
}
