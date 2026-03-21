<?php

namespace App\Jobs;

use App\Actions\Users\CreateUserInvitationsAction;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessUserInvitationBatchJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $emails
     */
    public function __construct(
        public array $emails,
        public string $actorUserId,
    ) {}

    public function handle(CreateUserInvitationsAction $createUserInvitationsAction): void
    {
        $actorUser = User::query()->findOrFail($this->actorUserId);

        $createUserInvitationsAction->execute($this->emails, $actorUser);
    }
}
