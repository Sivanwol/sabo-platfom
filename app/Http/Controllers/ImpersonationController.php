<?php

namespace App\Http\Controllers;

use App\Enums\AuditActionKey;
use App\Models\User;
use App\Services\Observability\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Lab404\Impersonate\Services\ImpersonateManager;

class ImpersonationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ImpersonateManager $impersonateManager,
    ) {}

    public function take(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        abort_unless($actor instanceof User && $actor->canImpersonate(), 403);
        abort_if($this->impersonateManager->isImpersonating(), 403);
        abort_if($actor->is($user), 403);
        abort_unless($user->canBeImpersonated(), 403);

        $this->impersonateManager->take($actor, $user, 'web');

        $this->auditLogger->log(
            actor: $actor,
            actionKey: AuditActionKey::UserImpersonationStarted->value,
            title: 'User impersonation started',
            entityType: User::class,
            entityId: (string) $user->getKey(),
            changeSummary: [
                'target_name' => $user->name,
                'target_role' => $user->role?->value,
            ],
        );

        return redirect()->to($this->resolvePlatformUrl($request));
    }

    public function leave(Request $request): RedirectResponse
    {
        abort_unless($this->impersonateManager->isImpersonating(), 403);

        $impersonatedUser = $request->user();
        $impersonator = $this->impersonateManager->getImpersonator();

        $this->impersonateManager->leave();

        if ($impersonator instanceof User && $impersonatedUser instanceof User) {
            $this->auditLogger->log(
                actor: $impersonator,
                actionKey: AuditActionKey::UserImpersonationEnded->value,
                title: 'User impersonation ended',
                entityType: User::class,
                entityId: (string) $impersonatedUser->getKey(),
                changeSummary: [
                    'target_name' => $impersonatedUser->name,
                    'target_role' => $impersonatedUser->role?->value,
                ],
            );
        }

        return redirect()->to($this->resolvePlatformUrl($request));
    }

    private function resolvePlatformUrl(Request $request): string
    {
        $scheme = $request->getScheme();
        $port = $request->getPort();
        $host = $request->getHost() === (string) config('platform.backoffice.domain')
            ? (string) config('platform.domain')
            : $request->getHost();

        return sprintf(
            '%s://%s%s',
            $scheme,
            $host,
            in_array($port, [80, 443], true) ? '' : ':'.$port,
        );
    }
}
