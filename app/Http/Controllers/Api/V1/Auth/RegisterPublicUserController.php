<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegisterPublicUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterPublicUserRequest;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class RegisterPublicUserController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(
        private readonly RegisterPublicUserAction $registerPublicUserAction,
    ) {}

    public function __invoke(RegisterPublicUserRequest $request): JsonResponse
    {
        $user = ($this->registerPublicUserAction)($request->validated());
        $user->sendEmailVerificationNotification();

        return $this->apiSuccess(
            message: __('app.auth.api.registration_pending'),
            data: [
                'user' => [
                    'id' => $user->getKey(),
                    'email' => $user->email,
                    'persona_type' => $user->persona_type?->value,
                ],
                'redirect' => route('platform.auth.verification.notice'),
            ],
        );
    }
}
