<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\ResetPublicPasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPublicPasswordRequest;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ResetPublicPasswordController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(
        private readonly ResetPublicPasswordAction $resetPublicPasswordAction,
    ) {}

    public function __invoke(ResetPublicPasswordRequest $request): JsonResponse
    {
        ($this->resetPublicPasswordAction)($request->validated());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->apiSuccess(
            message: __('app.auth.api.password_reset_success'),
            data: [
                'redirect' => route('platform.auth.login'),
            ],
        );
    }
}
