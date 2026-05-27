<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use Symfony\Component\HttpFoundation\JsonResponse;

class LoginController extends Controller
{
    public function __construct(
        private LoginService $loginService
    ) {
    }
    public function store(LoginRequest $request, ): JsonResponse
    {
        $user = $this->loginService->login($request->validated());
        $token = $this->loginService->createToken($user);

        return response()->json([
            'message' => __('auth.login_success'),
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'token' => $token,
            ],
        ]);
    }

    public function destroy(): JsonResponse
    {
        $this->loginService->logout(auth()->user());

        return response()->json([
            'message' => __('auth.logout_success'),
        ]);
    }
}
