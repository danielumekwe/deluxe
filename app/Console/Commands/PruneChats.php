<?php

namespace App\Console\Commands;

use App\Models\ChatConversation;
use App\Models\Setting;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('chat:prune')]
#[Description('Delete resolved live-chat conversations older than the retention period')]
class PruneChats extends Command
{
    public function handle(): int
    {
        $days = max(7, (int) Setting::get('chat_retention_days', 180));
        $count = 0;
        ChatConversation::where('status', 'resolved')->where('last_message_at', '<', now()->subDays($days))
            ->chunkById(200, function ($chunk) use (&$count) {
                $chunk->each->delete();
                $count += $chunk->count();
            });

        $this->info("Deleted {$count} resolved conversation(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
