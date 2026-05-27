<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\ResetPasswordService;
use Illuminate\Support\Facades\Password;

class ResetPasswordController extends Controller
{
    public function __construct(
        private ResetPasswordService $resetPasswordService
    ) {
    }

    public function store(ResetPasswordRequest $request)
    {
        $status = $this->resetPasswordService->reset($request->validated());

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __($status),
            ], 422);
        }

        return response()->json([
            'message' => __('auth.password_reset_success'),
        ]);
    }
}
