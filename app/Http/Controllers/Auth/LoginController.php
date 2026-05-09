<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function store(LoginRequest $request, LoginService $loginService)
    {
        $user = $loginService->login($request->validated());

        $request->session()->regenerate();

        return response()->json([
            'message' => __('auth.login_success'),
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function destroy(Request $request, LoginService $loginService)
    {
        $loginService->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => __('auth.logout_success'),
        ]);
    }
}
