<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutPublicUserController extends Controller
{
    use InteractsWithApiResponses;

    public function __invoke(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->apiSuccess(
            message: __('app.auth.api.logout_success'),
            data: [
                'redirect' => route('home'),
            ],
        );
    }
}
