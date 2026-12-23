<?php

namespace App\Models\Scheduling;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One stretch on one date in which a practitioner can be booked, on top of the opening hours.
 *
 * @property string $id
 * @property int $practitioner_id
 * @property CarbonImmutable $date
 * @property string $opens_at "08:00:00", as the clock on Aruba says
 * @property string $closes_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('extra_hours')]
#[Fillable(['practitioner_id', 'date', 'opens_at', 'closes_at'])]
class ExtraHours extends Model
{
    use HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date' => 'immutable_date:Y-m-d'];
    }
}
