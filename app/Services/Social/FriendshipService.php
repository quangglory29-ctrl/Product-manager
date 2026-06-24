<?php

namespace App\Services\Social;

use App\Models\User;
use App\Models\Friendship;
use App\Models\Conversation;

class FriendshipService
{
    public function areFriends(int $userId, int $friendId): bool
    {
        return Friendship::query()
            ->where('user_id', $userId)
            ->where('friend_id', $friendId)
            ->exists();
    }

    public function authorizeConversation(User $user, Conversation $conversation): void
    {
        abort_unless(
            $conversation->user_one_id === $user->id
            || $conversation->user_two_id === $user->id,
            403
        );
    }

}