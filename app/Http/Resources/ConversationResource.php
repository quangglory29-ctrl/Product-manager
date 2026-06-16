<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $otherUser = $this->otherUser($request->user()->id);

        return [
            'id' => $this->id,
            'other_user' => $otherUser ? [
                'id' => $otherUser->id,
                'name' => $otherUser->name,
                'avatar_url' => $otherUser->avatar ? '/storage/' . ltrim($otherUser->avatar, '/') : null,
                'public_token' => $otherUser->public_token,
            ] : null,
            'created_at' => optional($this->created_at)?->toISOString(),
        ];
    }
}