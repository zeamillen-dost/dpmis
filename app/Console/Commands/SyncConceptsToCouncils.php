<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncConceptsToCouncils extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'concepts:sync-councils';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto-forward queued concepts in tmp logs to councils';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Call your existing controller method
        $controller = app(\App\Http\Controllers\Proponents\ForwardProposalController::class);

        $result = $controller->autoForwardPending();

        // Show something in console
        $this->info($result);

        // Optional: log it too
        \Log::info('[concepts:sync-councils] ' . trim($result));

        return 0; // success
    }
}
