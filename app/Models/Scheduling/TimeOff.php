<?php

namespace App\Models\Scheduling;

use App\Enums\Scheduling\AppointmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A stretch in which the practice can't be booked, whatever the opening hours say.
 *
 * @property string $id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string|null $note for staff; visitors never see it
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('time_off')]
#[Fillable(['starts_at', 'ends_at', 'note'])]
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
     * Appointments that someone still has to move or cancel, because the practice is away then.
     *
     * @return Collection<int, Appointment>
     */
    public function inTheWay(): Collection
    {
        return Appointment::query()
            ->where('status', AppointmentStatus::Booked)
            ->where('starts_at', '<', $this->ends_at)
            ->where('ends_at', '>', $this->starts_at->max(now()))
            ->orderBy('starts_at')
            ->get();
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
