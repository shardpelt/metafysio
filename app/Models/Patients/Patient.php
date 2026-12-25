<?php

namespace App\Models\Patients;

use App\Concerns\Audited;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Dossier\Episode;
use App\Models\Scheduling\Appointment;
use Carbon\CarbonImmutable;
use Database\Factories\Patients\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Someone the practice treats. Only staff make one, never the booking form (docs/adr/0004). Names and dates stay
 * readable in the database, or nobody could be found; what is said about their health does not.
 *
 * @property string $id
 * @property string $name
 * @property CarbonImmutable $date_of_birth
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $guardian_name for someone under 18
 * @property string|null $guardian_phone
 * @property string $locale the language of the emails
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'date_of_birth', 'email', 'phone', 'guardian_name', 'guardian_phone', 'locale'])]
#[Hidden(['name', 'date_of_birth', 'email', 'phone', 'guardian_name', 'guardian_phone', 'locale'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use Audited, HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date_of_birth' => 'immutable_date:Y-m-d'];
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * What they still expect: also what was cancelled, until the email that says so has left.
     *
     * @return HasMany<Appointment, $this>
     */
    public function comingAppointments(): HasMany
    {
        return $this->appointments()->where('starts_at', '>', now())
            ->where(fn ($query) => $query->where('status', AppointmentStatus::Booked)->orWhere('awaits_cancel_mail', true));
    }

    /**
     * @return HasMany<Episode, $this>
     */
    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class);
    }

    /**
     * Enough to tell two people with the same name apart in a list.
     *
     * @return array{id: string, name: string, born: string}
     */
    public function line(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'born' => $this->date_of_birth->isoFormat('D MMMM YYYY')];
    }

    /**
     * By name.
     *
     * @param  Builder<Patient>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderBy('name')->orderBy('date_of_birth')->orderBy('id');
    }

    /**
     * Whose name has each of these words, in any order and without minding accents, or whose phone number has these
     * digits.
     *
     * shortcut: reads every patient, until that takes too long to feel instant
     *
     * @param  Builder<Patient>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->where(function (Builder $either) use ($words) {
            $either->where(function (Builder $name) use ($words) {
                foreach (preg_split('/\s+/', trim($words)) ?: [] as $word) {
                    $name->whereRaw('unaccent(name) ilike unaccent(?)', ['%'.addcslashes($word, '%_\\').'%']);
                }
            });

            if (strlen($digits = Str::numbers($words)) >= 4) {
                $either->orWhereRaw("regexp_replace(phone, '\D', '', 'g') like ?", ["%{$digits}%"]);
            }
        });
    }
}
