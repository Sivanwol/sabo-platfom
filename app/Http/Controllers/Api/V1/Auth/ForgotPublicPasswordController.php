<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPublicPasswordRequest;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class ForgotPublicPasswordController extends Controller
{
    use InteractsWithApiResponses;

    public function __invoke(ForgotPublicPasswordRequest $request): JsonResponse
    {
        Password::broker()->sendResetLink([
            'email' => mb_strtolower(trim((string) $request->validated('email'))),
        ]);

        return $this->apiSuccess(
            message: __('app.auth.api.reset_link_sent'),
            data: [
                'redirect' => route('platform.auth.login'),
            ],
        );
    }
}
