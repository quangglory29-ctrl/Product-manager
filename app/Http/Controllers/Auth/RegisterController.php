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
    public function __construct(
        private RegistrationService $registrationService,
        private EmailVerificationService $emailVerificationService
    ) {
    }

    public function create()
    {
        return response()->json([
            'message' => __('auth.endpoints.register'),
        ]);
    }

    public function store(RegisterRequest $request)
    {
        $user = $this->registrationService->register($request->validated());
        return response()->json([
            'message' => __('auth.register_success'),
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
            ],
        ], 201);
    }

    public function confirmEmail(Request $request)
    {
        try {
            $this->emailVerificationService->verify($request->query('token'));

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
