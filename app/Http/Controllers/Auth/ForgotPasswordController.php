<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\ForgotPasswordService;

class ForgotPasswordController extends Controller
{
    public function store(ForgotPasswordRequest $request, ForgotPasswordService $service)
    {
        $service->sendResetLink($request->validated()['email']);

        // Trả message chung để tránh lộ email tồn tại/không
        return response()->json([
            'message' => 'If the email exists, a reset link has been sent.',
        ]);
    }
}
