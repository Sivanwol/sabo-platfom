<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\AttemptPublicLoginAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginPublicUserRequest;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class LoginPublicUserController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(
        private readonly AttemptPublicLoginAction $attemptPublicLoginAction,
    ) {}

    public function __invoke(LoginPublicUserRequest $request): JsonResponse
    {
        $user = ($this->attemptPublicLoginAction)($request, $request->validated());

        return $this->apiSuccess(
            message: __('app.auth.api.login_success'),
            data: [
                'user' => [
                    'id' => $user->getKey(),
                    'email' => $user->email,
                    'name' => $user->name,
                ],
                'redirect' => route('platform.messaging.inbox.index'),
            ],
        );
    }
}
