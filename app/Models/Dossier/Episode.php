<?php

namespace App\Models\Dossier;

use App\Concerns\Audited;
use App\Enums\Dossier\Side;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Carbon\CarbonImmutable;
use Database\Factories\Dossier\EpisodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One patient's course of treatment for one complaint. PostgreSQL refuses a visit of someone else in it.
 *
 * @property string $id
 * @property string $patient_id
 * @property string $complaint_id
 * @property Side|null $side
 * @property CarbonImmutable $opened_on
 * @property CarbonImmutable|null $closed_on
 * @property string|null $diagnosis
 * @property string|null $referral who sent them, and when
 * @property int|null $approved_visits how many an insurer agreed to
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Patient $patient
 * @property-read Complaint $complaint
 * @property-read int $visits
 */
#[Fillable(['patient_id', 'complaint_id', 'side', 'opened_on', 'closed_on', 'diagnosis', 'referral', 'approved_visits'])]
#[Hidden(['patient_id', 'complaint_id', 'side', 'opened_on', 'closed_on', 'diagnosis', 'referral', 'approved_visits'])]
class Episode extends Model
{
    /** @use HasFactory<EpisodeFactory> */
    use Audited, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'side' => Side::class,
            'opened_on' => 'immutable_date:Y-m-d',
            'closed_on' => 'immutable_date:Y-m-d',
            'diagnosis' => 'encrypted',
            'referral' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Complaint, $this>
     */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * What a list or a choice shows. Needs the "listed" scope.
     *
     * @return array{id: string, complaint: string, region: string, side: string|null, opened: string, closed: string|null, visits: int, approved: int|null}
     */
    public function line(): array
    {
        return [
            'id' => $this->id,
            'complaint' => $this->complaint->name,
            'region' => $this->complaint->region->value,
            'side' => $this->side?->value,
            'opened' => $this->opened_on->isoFormat('D MMMM YYYY'),
            'closed' => $this->closed_on?->isoFormat('D MMMM YYYY'),
            'visits' => $this->visits,
            'approved' => $this->approved_visits,
        ];
    }

    /**
     * The open ones first, then the latest. With what line() needs; the visits are counted, never kept.
     *
     * @param  Builder<Episode>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query
            ->with('complaint')
            ->withCount(['appointments as visits' => fn (Builder $visits) => $visits->where('status', AppointmentStatus::Attended)])
            ->orderByRaw('closed_on is not null')->latest('opened_on')->latest('id');
    }
}
