<?php

namespace App\Models\Contact;

use App\Concerns\Audited;
use Carbon\CarbonImmutable;
use Database\Factories\Contact\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * What a visitor wrote in the contact form. It is there until staff has answered it, and then it is removed: it
 * belongs to no dossier. People write about their health in it, so the text is encrypted.
 *
 * @property string $id
 * @property string $name
 * @property string $reply_to a phone number or an email address
 * @property string $text
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable(['name', 'reply_to', 'text'])]
#[Hidden(['name', 'reply_to', 'text'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use Audited, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'text' => 'encrypted',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * Whoever waits longest comes first.
     *
     * @param  Builder<Message>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }
}
