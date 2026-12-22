<?php

namespace App\Console\Commands;

use App\Models\AiConversation;
use App\Models\AiPendingAction;
use Illuminate\Console\Command;

class PruneAiAssistantDataCommand extends Command
{
    protected $signature = 'ai:prune-data';

    protected $description = 'Prune expired AI pending actions and old AI conversations beyond retention policy';

    public function handle(): int
    {
        $retentionDays = max(1, (int) config('ai.retention_days', 30));
        $cutoff = now()->subDays($retentionDays);

        $deletedActions = AiPendingAction::query()
            ->where('expires_at', '<', now()->subHours(2))
            ->delete();

        $deletedConversations = AiConversation::query()
            ->where(function ($query) use ($cutoff) {
                $query->where('last_activity_at', '<', $cutoff)
                    ->orWhere(function ($sub) use ($cutoff) {
                        $sub->whereNull('last_activity_at')->where('updated_at', '<', $cutoff);
                    });
            })
            ->delete();

        $this->info("Pruned {$deletedConversations} AI conversation(s) and {$deletedActions} expired pending action(s).");

        return self::SUCCESS;
    }
}
