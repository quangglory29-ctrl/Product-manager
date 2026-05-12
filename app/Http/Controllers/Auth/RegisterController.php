<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\RegistrationService;
use Exception;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    public function create()
    {
        return response()->json([
            'message' => __('auth.endpoints.register'),
        ]);
    }

    public function store(RegisterRequest $request,  RegistrationService $registrationService)
    {
        $registrationResult = $registrationService->register($request->validated());
        $user = $registrationResult['user'];

        return response()->json([
            'message' => __('auth.register_success'),
            'debug_verification_url' => $registrationResult['verification_url'] ?? null,
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'verification_url' => $registrationResult['verification_url'],
            ],
        ], 201);
    }

    public function confirmEmail(
        Request $request,
        EmailVerificationService $emailVerificationService
    ) {
        try {
            $emailVerificationService->verify($request->query('token'));

            return response()->json([
                'message' => __('auth.email_confirmed'),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
