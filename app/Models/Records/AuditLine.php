<?php

namespace App\Models\Records;

use App\Enums\Records\AuditAction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Someone opened a page with people's data on it, or changed something about a person. The line says who, when and
 * what, never the data itself. Lines are only added.
 *
 * @property int $id
 * @property int|null $user_id null is the booker, or the app by itself
 * @property AuditAction $action
 * @property string|null $address of the page that was opened
 * @property string|null $subject_type the table of what was changed
 * @property string|null $subject_id
 * @property list<string>|null $fields the names of what was changed
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'action', 'address', 'subject_type', 'subject_id', 'fields'])]
class AuditLine extends Model
{
    public const null UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'fields' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The latest first.
     *
     * @param  Builder<AuditLine>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Changes of these, and every page with the id of one in the address.
     *
     * shortcut: reads all lines, until that takes more than a second
     *
     * @param  Builder<AuditLine>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function about(Builder $query, array $ids): void
    {
        $query->where(function (Builder $either) use ($ids) {
            $either->whereIn('subject_id', $ids);

            foreach ($ids as $id) {
                $either->orWhereLike('address', "%{$id}%");
            }
        });
    }
}
