<?php

namespace App\Models\Scheduling;

use App\Concerns\Audited;
use App\Enums\Scheduling\AppointmentChange;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Dossier\Episode;
use App\Models\Intake\Intake;
use App\Models\Patients\Patient;
use App\Models\User;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Database\Factories\Scheduling\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One service, at one time, for one person, with one practitioner. PostgreSQL refuses two that overlap.
 *
 * Who comes is what was typed in the form. Staff link the patient, at the first visit (docs/adr/0004). What says something about a person is
 * hidden: a page gets it field by field, or not at all.
 *
 * @property string $id
 * @property string $service_id
 * @property int $practitioner_id
 * @property string|null $patient_id empty until staff say who it is
 * @property string|null $episode_id of that patient
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at copied from the service's length when it was booked
 * @property AppointmentStatus $status
 * @property string|null $price copied from the service when it was booked
 * @property string $name of who comes
 * @property CarbonImmutable|null $date_of_birth
 * @property string|null $email of the booker, who may be someone else
 * @property string|null $phone
 * @property string|null $guardian_name for someone under 18
 * @property string|null $guardian_phone
 * @property list<array{question: string, answer: string}>|null $answers to the practice's questions, each with the words of then
 * @property string $locale the language of the emails
 * @property string|null $campaign the code in the link of the ad that brought the booker
 * @property bool $awaits_cancel_mail whether the email that it is off still has to leave
 * @property CarbonImmutable|null $mail_failed_at when we gave up on the latest email to the booker
 * @property CarbonImmutable|null $reminded_at when the last reminder was sent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Service $service
 * @property-read User $practitioner
 * @property-read Patient|null $patient
 * @property-read Episode|null $episode
 * @property-read Intake|null $intake the questionnaire, when it was filled in
 */
#[Fillable(['service_id', 'practitioner_id', 'patient_id', 'episode_id', 'starts_at', 'ends_at', 'status', 'price', 'name', 'date_of_birth', 'email', 'phone', 'guardian_name', 'guardian_phone', 'answers', 'locale', 'campaign'])]
#[Hidden(['patient_id', 'episode_id', 'name', 'date_of_birth', 'email', 'phone', 'guardian_name', 'guardian_phone', 'answers'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use Audited, HasFactory, HasUuids;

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
            'status' => AppointmentStatus::class,
            'price' => 'decimal:2',
            'date_of_birth' => 'immutable_date:Y-m-d',
            'answers' => 'encrypted:array',
            'awaits_cancel_mail' => 'boolean',
            'mail_failed_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Episode, $this>
     */
    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    /**
     * @return HasOne<Intake, $this>
     */
    public function intake(): HasOne
    {
        return $this->hasOne(Intake::class);
    }

    /**
     * One at a time per practitioner, whatever changes. Without it, those who save at the same moment wait for each
     * other, and PostgreSQL stops them with an error that isn't about the time. In a transaction of its own, so that a
     * refusal leaves one around it usable.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options) {
            // Who has it now: a colleague may have given it away since it was read. Locked too, so that it stays so.
            // When it was erased since, with its dossier, this stops: Laravel would say that it saved a row that isn't there.
            $current = $this->exists ? self::query()->whereKey($this->getKey())->lock('for no key update')->valueOrFail('practitioner_id') : null;

            User::query()
                // Whoever gives it away too, and always in the same order, or two who swap a visit wait for each other.
                ->whereKey([$current, $this->practitioner_id])
                ->orderBy('id')
                // Not lockForUpdate(): that also stops every line in the audit log that points to them.
                ->lock('for no key update')
                ->get('id');

            return parent::save($options);
        });
    }

    /** Another number after each change, for a page that has to know whether it still shows how things are. */
    public function version(): int
    {
        return $this->updated_at->unix();
    }

    /** Whether there are questions that the booker can still answer. */
    public function awaitsIntake(): bool
    {
        return $this->status === AppointmentStatus::Booked && $this->service->questionnaire_id !== null && ! $this->intake()->exists();
    }

    /**
     * What a list on the page of a patient shows. It says no name: the page does.
     *
     * @return array<string, mixed>
     */
    public function line(): array
    {
        return [
            'id' => $this->id,
            'moment' => PracticeClock::local($this->starts_at)->isoFormat('D MMMM YYYY, LT'),
            'service' => (string) $this->service->name,
            'practitioner' => $this->practitioner->name,
            'status' => $this->status->value,
            'intake' => $this->intake !== null,
            'ahead' => $this->starts_at->isFuture(),
        ];
    }

    /** Its own length, which the service may have changed since. */
    public function minutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }

    /** Until when the booker can move or cancel it. */
    public function deadline(): CarbonImmutable
    {
        return $this->starts_at->subHours(config('practice.booking.change_hours'));
    }

    /**
     * Whether they are under 18 on that day, and nobody was asked for a parent or guardian because they aren't at the
     * time it has now. When staff took it without one for a child, they know: then every day is right.
     *
     * @param  string  $day  "2027-01-11", which can be compared as text
     */
    public function lacksGuardianOn(string $day): bool
    {
        if ($this->date_of_birth === null || $this->guardian_name !== null) {
            return false;
        }

        $adult = $this->date_of_birth->addYears(18)->toDateString();

        return $day < $adult && PracticeClock::local($this->starts_at)->toDateString() >= $adult;
    }

    public function isChangeable(): bool
    {
        return $this->status === AppointmentStatus::Booked && $this->deadline()->isFuture();
    }

    /**
     * What staff can make of it now: docs/design/booking.md, "An appointment's life".
     *
     * @return list<AppointmentStatus>
     */
    public function nextStatuses(): array
    {
        $dayHasCome = PracticeClock::local($this->starts_at)->startOfDay()->isPast();

        return match ($this->status) {
            AppointmentStatus::Booked => [...$dayHasCome ? [AppointmentStatus::Attended, AppointmentStatus::Missed] : [], AppointmentStatus::Cancelled],
            AppointmentStatus::Attended => [AppointmentStatus::Missed, AppointmentStatus::Booked],
            AppointmentStatus::Missed => [AppointmentStatus::Attended, AppointmentStatus::Booked],
            AppointmentStatus::Cancelled => [],
        };
    }

    /** When we gave up on an email about this change, or null when one left. If it said that the visit is off, nobody waits for it any more. */
    public function markMailFailed(?CarbonImmutable $at, AppointmentChange $change): void
    {
        $this->note(['mail_failed_at' => $at, ...$change === AppointmentChange::Cancelled ? ['awaits_cancel_mail' => false] : []]);
    }

    public function markReminded(): void
    {
        $this->note(['reminded_at' => now()]);
    }

    public function linkTo(?Patient $patient): void
    {
        // An episode of someone else can't be this one's.
        $this->note(['patient_id' => $patient?->id, 'episode_id' => $patient?->id === $this->patient_id ? $this->episode_id : null]);
    }

    public function putIn(?Episode $episode): void
    {
        $this->note(['episode_id' => $episode?->id]);
    }

    /**
     * What we did about it is no change of the appointment, so updated_at stays: the calendar file and the
     * reminders go by when it was last changed.
     *
     * @param  array<string, CarbonImmutable|string|bool|null>  $values
     */
    private function note(array $values): void
    {
        self::withoutTimestamps(fn () => $this->forceFill($values)->save());
    }

    /**
     * Appointments that keep their time.
     *
     * @param  Builder<Appointment>  $query
     */
    #[Scope]
    protected function standing(Builder $query): void
    {
        $query->where('status', '!=', AppointmentStatus::Cancelled);
    }

    /**
     * What was booked with this email address, without what was cancelled.
     *
     * @param  Builder<Appointment>  $query
     */
    #[Scope]
    protected function bookedWith(Builder $query, string $email): void
    {
        $query->standing()->whereRaw('lower(email) = lower(?)', [$email]);
    }
}
