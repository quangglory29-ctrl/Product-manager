<?php

namespace App\Events;

use App\Http\Resources\MessageResource;
use App\Models\Message;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MessageSent implements ShouldBroadcastNow
{
    public function __construct(public Message $message)
    {
        $this->message->load(['sender', 'conversation']);
    }

    public function broadcastOn(): array
    {
        $recipientId = $this->recipientId();

        return [
            new PrivateChannel('conversation.' . $this->message->conversation_id),
            new PrivateChannel('user.' . $recipientId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => (new MessageResource($this->message))->resolve(),
            'recipient_id' => $this->recipientId(),
            'sender_public_token' => $this->message->sender?->public_token,
        ];
    }

    private function recipientId(): int
    {
        $conversation = $this->message->conversation;

        return $conversation->user_one_id === $this->message->sender_id
            ? $conversation->user_two_id
            : $conversation->user_one_id;
    }
}
