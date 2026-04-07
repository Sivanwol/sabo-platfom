<?php

namespace App\Console\Commands;

use App\Actions\Messaging\PruneMessagingContentAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('messaging:prune {--force : Ignore the configured retention window and flush now}')]
#[Description('Prune messaging payloads based on retention settings')]
class MessagingPruneCommand extends Command
{
    public function __construct(private readonly PruneMessagingContentAction $pruneMessagingContentAction)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $result = $this->pruneMessagingContentAction->execute((bool) $this->option('force'));

        $this->info(sprintf(
            'Messaging prune complete. Messages: %d, Rooms: %d, Polls: %d',
            $result['deleted_messages'],
            $result['deleted_rooms'],
            $result['deleted_polls'],
        ));

        return self::SUCCESS;
    }
}
