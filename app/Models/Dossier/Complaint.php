<?php

namespace App\Models\Dossier;

use App\Enums\Dossier\Region;
use Database\Factories\Dossier\ComplaintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A kind of problem in the practice's own list. It says nothing about a person; an episode does.
 *
 * @property string $id
 * @property Region $region
 * @property string $name
 * @property bool $is_hidden no longer offered for a new episode
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['region', 'name', 'is_hidden'])]
class Complaint extends Model
{
    /** @use HasFactory<ComplaintFactory> */
    use HasFactory, HasUuids;

    protected $attributes = ['is_hidden' => false];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['region' => Region::class, 'is_hidden' => 'boolean'];
    }

    /**
     * By name. The regions have an order of their own, that of the enum.
     *
     * @param  Builder<Complaint>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }
}
