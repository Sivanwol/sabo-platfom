<?php

namespace App\Jobs;

use App\Actions\Users\RefreshAccessRestrictionsCacheAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RefreshAccessRestrictionsCacheJob implements ShouldQueue
{
    use Queueable;

    public function handle(RefreshAccessRestrictionsCacheAction $refreshAccessRestrictionsCacheAction): void
    {
        $refreshAccessRestrictionsCacheAction->execute();
    }
}
