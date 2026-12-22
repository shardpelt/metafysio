<?php

namespace App\Models\Content;

use App\Models\Scheduling\Service;
use App\Support\Languages;
use App\Support\TranslatedText;
use Database\Factories\Content\SpecialtyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Something the practice treats, with a page of its own that an ad links to.
 *
 * @property string $id
 * @property string $slug its address, made once from the name in the main language
 * @property TranslatedText $name
 * @property TranslatedText $summary
 * @property TranslatedText $body plain text; an empty line starts a paragraph
 * @property string|null $service_id the visit it starts with, shown with its price
 * @property int $position
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Service|null $service
 */
#[Fillable(['name', 'summary', 'body', 'service_id', 'position', 'is_published'])]
class Specialty extends Model
{
    /** @use HasFactory<SpecialtyFactory> */
    use HasFactory, HasUuids;

    protected static function booted(): void
    {
        // Ads point to the address, so it never follows a change of the name.
        static::creating(function (Specialty $specialty) {
            $slug = Str::slug($specialty->name->toArray()[Languages::main()], dictionary: ['&' => 'and']);
            $isFree = $slug !== '' && self::query()->where('slug', $slug)->doesntExist();

            $specialty->slug = $isFree ? $slug : trim($slug.'-'.Str::lower(Str::random(5)), '-');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => TranslatedText::class,
            'summary' => TranslatedText::class,
            'body' => TranslatedText::class,
            'is_published' => 'boolean',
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
     * Specialties the public may see.
     *
     * @param  Builder<Specialty>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * The order the practice chose, for every list of specialties.
     *
     * @param  Builder<Specialty>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderBy('position')->orderBy('created_at')->orderBy('id');
    }
}
