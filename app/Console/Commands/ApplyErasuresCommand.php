<?php

namespace App\Console\Commands;

use App\Actions\Records\ApplyErasure;
use App\Models\Records\Erasure;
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
    public function handle(ApplyErasure $apply): int
    {
        $erasures = Erasure::query()->oldest()->get();
        $back = $erasures->filter(fn (Erasure $erasure) => $apply->handle($erasure))->count();

        $this->info("Erasures in the list: {$erasures->count()}. Removed again: {$back}.");

        return self::SUCCESS;
    }
}
