<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\ForgotPasswordService;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function __construct(
        private ForgotPasswordService $forgotPasswordService
    ) {
    }

    public function store(ForgotPasswordRequest $request)
    {
        $result = $this->forgotPasswordService->sendResetLink($request->validated()['email']);

        $response = [
            'message' => $result['status'] === Password::RESET_LINK_SENT
                ? __('auth.reset_link_sent')
                : __($result['status']),
        ];

        return response()->json($response);
    }
}
