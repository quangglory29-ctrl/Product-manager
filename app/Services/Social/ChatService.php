<?php

namespace App\Services\Social;

use App\Models\Conversation;
use App\Models\User;

class ChatService
{
    public function getOrCreateConversation(User $user, int $friendId): Conversation
    {
        $userOneId = min($user->id, $friendId);
        $userTwoId = max($user->id, $friendId);

        return Conversation::query()->firstOrCreate([
            'user_one_id' => $userOneId,
            'user_two_id' => $userTwoId,
        ]);
    }
}