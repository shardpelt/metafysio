<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\Service;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Stores a new or a changed service, together with who does it.
 */
class SaveService
{
    /**
     * @param  array<string, mixed>  $values  what a service has, and "practitioners": the ids of who does it
     */
    public function handle(Service $service, array $values): void
    {
        DB::transaction(function () use ($service, $values) {
            $service->fill(Arr::except($values, 'practitioners'))->save();
            $service->practitioners()->sync($values['practitioners']);
        });
    }
}
