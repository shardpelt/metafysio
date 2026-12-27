<?php

namespace App\Models\Records;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A dossier that was erased, or an empty patient or an episode that was removed: which ids it had, when, and by whom. Backups still
 * have it until they expire, so after restoring one the list is applied again (docs/adr/0006). Lines are only added.
 *
 * @property string $id
 * @property string|null $patient_id empty when only an episode was removed
 * @property string|null $episode_id
 * @property list<string> $appointment_ids also those that a backup doesn't link to the patient yet
 * @property int $user_id
 * @property CarbonImmutable $created_at
 */
#[Fillable(['patient_id', 'episode_id', 'appointment_ids', 'user_id'])]
class Erasure extends Model
{
    use HasUuids;

    public const null UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['appointment_ids' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
