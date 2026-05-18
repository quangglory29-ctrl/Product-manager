<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function show(Request $request)
    {
        return response()->json([
            'message' => __('auth.user_retrieved'),
            'data' => new UserResource($request->user()->loadMissing('role.permissions')),
        ]);
    }
}
