<?php

namespace App\Models\Scheduling;

use App\Models\Intake\Questionnaire;
use App\Models\User;
use App\Support\Question;
use App\Support\TranslatedText;
use Database\Factories\Scheduling\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What a visitor can book: a first visit, a follow-up, a shockwave session.
 *
 * @property string $id
 * @property TranslatedText $name
 * @property TranslatedText $description
 * @property int $minutes
 * @property string|null $price in the practice's currency; empty means the price is not shown
 * @property bool $is_published
 * @property Collection<int, Question> $questions on its booking form
 * @property string|null $questionnaire_id for before the visit
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Questionnaire|null $questionnaire
 */
#[Fillable(['name', 'description', 'minutes', 'price', 'is_published', 'questions', 'questionnaire_id'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, HasUuids;

    /** On its booking form: one that asks more loses people. A longer list comes after booking. */
    public const int MOST_QUESTIONS = 5;

    protected $attributes = ['questions' => '[]'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => TranslatedText::class,
            'description' => TranslatedText::class,
            'price' => 'decimal:2',
            'is_published' => 'boolean',
            'questions' => Question::class,
        ];
    }

    /**
     * Who does it.
     *
     * @return BelongsToMany<User, $this>
     */
    public function practitioners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'practitioner_service', relatedPivotKey: 'practitioner_id');
    }

    /**
     * @return BelongsTo<Questionnaire, $this>
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    /**
     * Services the public may see.
     *
     * @param  Builder<Service>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * The order of every list of services.
     *
     * @param  Builder<Service>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }
}
