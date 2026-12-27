<?php

namespace App\Console\Commands;

use App\Actions\Records\RepeatErasures;
use App\Models\Contact\Message;
use App\Models\Scheduling\Appointment;
use App\Support\PracticeClock;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('erasures:apply')]
#[Description('Remove every erased dossier again, after restoring a backup')]
class ApplyErasuresCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(RepeatErasures $repeat): int
    {
        ['listed' => $listed, 'removed' => $removed, 'visits' => $visits, 'messages' => $messages] = $repeat->handle();

        $this->info("Erasures in the list: {$listed}. Removed again: {$removed}.");

        if ($visits->isNotEmpty()) {
            $this->line('These appointments were linked to another patient or taken out of an episode after the backup, and have no patient now. Open each one and link it again:');
            // Not the page of the appointment: that has no button to link one that was cancelled.
            $visits->each(fn (Appointment $visit) => $this->line('  '.PracticeClock::words($visit->starts_at).': '.route('practice.appointments.patient.edit', $visit)));
        }

        if ($messages->isNotEmpty()) {
            $this->line('These messages came from the email address or phone of someone who was removed. Read them at '.route('practice.messages.index').', and remove what is of someone who was erased:');
            $messages->each(fn (Message $message) => $this->line('  '.PracticeClock::words($message->created_at)));
        }

        return self::SUCCESS;
    }
}
