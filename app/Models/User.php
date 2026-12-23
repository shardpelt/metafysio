<?php

namespace App\Models;

use App\Concerns\Audited;
use App\Enums\Scheduling\AppointmentStatus;
use App\Enums\StaffRole;
use App\Mail\PasswordLink;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\ExtraHours;
use App\Models\Scheduling\Service;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Someone's login of the practice side. Whoever leaves is switched off, never removed: their work points to them.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property StaffRole $role
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Audited, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** None: a cookie that keeps someone logged in skips the second factor and the lock. */
    protected $rememberTokenName = '';

    /**
     * In the queue, so that the page which asks for it takes as long for an address without a login.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        Mail::queue(new PasswordLink($this, $token));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => StaffRole::class,
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * What this practitioner does, and so can be booked for.
     *
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'practitioner_service', 'practitioner_id');
    }

    /**
     * @return HasMany<ExtraHours, $this>
     */
    public function extraHours(): HasMany
    {
        return $this->hasMany(ExtraHours::class, 'practitioner_id');
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'practitioner_id');
    }

    /**
     * Appointments that are still going to happen, the first one first.
     *
     * @return HasMany<Appointment, $this>
     */
    public function comingAppointments(): HasMany
    {
        return $this->appointments()->where('status', AppointmentStatus::Booked)->where('ends_at', '>', now())->orderBy('starts_at');
    }

    /**
     * The practitioners who work here now, in the order of every list of them.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function treating(Builder $query): void
    {
        $query->where('is_active', true)->where('role', '!=', StaffRole::Owner)->orderBy('id');
    }
}
