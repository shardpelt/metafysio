<?php

namespace App\Models\Scheduling;

use App\Enums\Scheduling\AppointmentStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A stretch in which a practitioner, or everyone, can't be booked, whatever the opening hours say.
 *
 * @property string $id
 * @property int|null $practitioner_id empty is everyone
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string|null $note for staff; visitors never see it
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $practitioner
 */
#[Table('time_off')]
#[Fillable(['practitioner_id', 'starts_at', 'ends_at', 'note'])]
class TimeOff extends Model
{
    use HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Appointments that someone still has to move or cancel, because nobody is there to treat them.
     *
     * @return Collection<int, Appointment>
     */
    public function inTheWay(): Collection
    {
        return Appointment::query()
            ->when($this->practitioner_id, fn ($query, int $id) => $query->where('practitioner_id', $id))
            ->where('status', AppointmentStatus::Booked)
            ->where('starts_at', '<', $this->ends_at)
            ->where('ends_at', '>', $this->starts_at->max(now()))
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * What keeps any of these practitioners away.
     *
     * @param  Builder<TimeOff>  $query
     * @param  iterable<int>  $practitioners  their ids
     */
    #[Scope]
    protected function of(Builder $query, iterable $practitioners): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('practitioner_id')->orWhereIn('practitioner_id', $practitioners));
    }

    /**
     * What is going on now or still to come, the first one first.
     *
     * @param  Builder<TimeOff>  $query
     */
    #[Scope]
    protected function coming(Builder $query): void
    {
        $query->where('ends_at', '>', now())->orderBy('starts_at');
    }
}
