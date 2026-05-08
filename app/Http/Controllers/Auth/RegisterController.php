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
            'message' => 'Register endpoint is available. Submit a POST request to register.',
        ]);
    }

    public function store(
        RegisterRequest $request,
        RegistrationService $registrationService
    ) {
        $user = $registrationService->register($request->validated());

        return response()->json([
            'message' => 'Register success. Please check your email.',
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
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
                'message' => 'Email confirmed successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
