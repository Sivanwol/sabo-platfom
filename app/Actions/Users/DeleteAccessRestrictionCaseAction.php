<?php

namespace App\Actions\Users;

use App\Models\AccessRestrictionCase;
use Illuminate\Support\Facades\DB;

class DeleteAccessRestrictionCaseAction
{
    public function __construct(private readonly RefreshAccessRestrictionsCacheAction $refreshAccessRestrictionsCacheAction, private readonly RecalculateUserRestrictionStateAction $recalculateUserRestrictionStateAction) {}

    public function execute(AccessRestrictionCase $restrictionCase): void
    {
        DB::transaction(function () use ($restrictionCase): void {
            $user = $restrictionCase->user;

            $restrictionCase->identifiers()->delete();
            $restrictionCase->delete();

            if ($user !== null) {
                $this->recalculateUserRestrictionStateAction->execute($user);
            }
        });

        $this->refreshAccessRestrictionsCacheAction->execute();
    }
}
