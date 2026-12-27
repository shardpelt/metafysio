<?php

namespace App\Actions\Records;

use App\Models\Contact\Message;
use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\Scheduling\Appointment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Does every erasure on the list again, after a restored backup brought some of it back (docs/recipes.md). Nobody has to
 * remember who was erased since the backup: the list knows. What only a person can do, it gives back.
 */
class RepeatErasures
{
    public function __construct(private readonly ApplyErasure $apply) {}

    /**
     * The visits that it gives back have no patient any more. The messages may be of someone who was erased.
     *
     * @return array{listed: int, removed: int, visits: Collection<int, Appointment>, messages: Collection<int, Message>}
     */
    public function handle(): array
    {
        // All of it or nothing: a second time doesn't know any more what is left for a person to do.
        return DB::transaction(function () {
            $erasures = Erasure::query()->oldest()->oldest('id')->get();
            $back = Patient::query()->whereKey($erasures->pluck('patient_id'))->get();
            $messages = Message::query()->cameFrom($back->flatMap(fn (Patient $patient) => [$patient->email, $patient->phone])->all())->listed()->get();

            // Their own visits go by the ids on the list. Any other one was linked to someone else after the backup, and
            // stays. So does one in an episode that was removed: it was taken out of it first, often as it was someone else's.
            $visits = Appointment::query()->whereIn('patient_id', $back->modelKeys())->orWhereIn('episode_id', $erasures->pluck('episode_id')->filter())->get()->each(fn (Appointment $visit) => $visit->linkTo(null));
            $removed = $erasures->filter(fn (Erasure $erasure) => $this->apply->handle($erasure))->count();

            return [
                'listed' => $erasures->count(),
                'removed' => $removed,
                'visits' => Appointment::query()->whereKey($visits->modelKeys())->orderBy('starts_at')->get(),
                'messages' => $messages,
            ];
        });
    }
}
