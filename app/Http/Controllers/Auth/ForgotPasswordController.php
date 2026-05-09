<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\ForgotPasswordService;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function store(ForgotPasswordRequest $request, ForgotPasswordService $service)
    {
        $result = $service->sendResetLink($request->validated()['email']);

        $response = [
            'message' => $result['status'] === Password::RESET_LINK_SENT
                ? 'If the email exists, a reset link has been sent.'
                : __($result['status']),
        ];

        // Chỉ bật ở local/dev để test
        if (app()->environment('local') && !empty($result['debug_reset_url'])) {
            $response['debug_reset_url'] = $result['debug_reset_url'];
        }

        return response()->json($response);
    }
}
