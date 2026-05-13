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
                ? __('auth.reset_link_sent')
                : __($result['status']),
        ];

        return response()->json($response);
    }
}
