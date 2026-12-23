<?php

namespace App\Models\Intake;

use App\Support\Question;
use Database\Factories\Intake\QuestionnaireFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Questions of the practice for whoever booked a service, to answer before the visit.
 *
 * @property string $id
 * @property string $name for staff; whoever fills it in never sees it
 * @property Collection<int, Question> $questions
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'questions'])]
class Questionnaire extends Model
{
    /** @use HasFactory<QuestionnaireFactory> */
    use HasFactory, HasUuids;

    /** More than anyone answers on a phone; it only stops a mistake. */
    public const int MOST_QUESTIONS = 40;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['questions' => Question::class];
    }

    /**
     * By name.
     *
     * @param  Builder<Questionnaire>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }
}
