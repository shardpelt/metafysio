<?php

namespace App\Concerns;

use App\Enums\Records\AuditAction;
use App\Models\Records\AuditLine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * For every model that says something about a person, and for logins: each change leaves a line in the audit log,
 * whoever makes it.
 * An update() or delete() on a query skips this, so don't use those on such a model.
 *
 * @phpstan-require-extends Model
 */
trait Audited
{
    protected static function bootAudited(): void
    {
        static::created(fn (self $model) => $model->audit(AuditAction::Made));
        static::updated(fn (self $model) => $model->audit(AuditAction::Changed, array_keys($model->getChanges())));
        static::deleted(fn (self $model) => $model->audit(AuditAction::Removed));
    }

    /**
     * @param  list<string>|null  $fields  their names only: what was in them is about a person
     */
    public function audit(AuditAction $action, ?array $fields = null): void
    {
        AuditLine::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $this->getTable(),
            'subject_id' => $this->getKey(),
            'fields' => $fields === null ? null : array_values(array_diff($fields, ['updated_at'])),
        ]);
    }
}
