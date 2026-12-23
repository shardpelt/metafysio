<?php

namespace App\Models\Intake;

use App\Concerns\Audited;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A questionnaire, filled in for one appointment. It keeps the words of the questions as they were read, so nothing
 * that happens to the questionnaire changes it.
 *
 * @property string $id
 * @property string $appointment_id
 * @property string $name of the questionnaire
 * @property list<array{question: string, answer: string}> $answers
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable(['appointment_id', 'name', 'answers'])]
#[Hidden(['name', 'answers'])]
class Intake extends Model
{
    use Audited, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answers' => 'encrypted:array',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
