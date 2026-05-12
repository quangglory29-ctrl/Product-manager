<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use Symfony\Component\HttpFoundation\JsonResponse;

class LoginController extends Controller
{
    public function store(LoginRequest $request, LoginService $loginService): JsonResponse
    {
        $user = $loginService->login($request->validated());
        $token = $loginService->createToken($user);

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

    public function destroy(LoginService $loginService): JsonResponse
    {
        $loginService->logout(auth()->user());

        return response()->json([
            'message' => __('auth.logout_success'),
        ]);
    }
}
