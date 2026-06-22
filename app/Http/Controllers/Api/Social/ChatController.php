<?php

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Http\Requests\Social\StoreMessageRequest;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\FriendResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Events\MessageSent;

class ChatController extends Controller
{
    public function friends(Request $request): JsonResponse
    {
        return response()->json([
            'data' => FriendResource::collection($request->user()->friends()->get()),
        ]);
    }

    public function conversation(Request $request, string $locale, string $friendToken): JsonResponse
    {
        $friend = User::query()
            ->where('public_token', $friendToken)
            ->firstOrFail();

        abort_unless($this->areFriends($request->user()->id, $friend->id), 403);

        $conversation = $this->getOrCreateConversation($request->user()->id, $friend->id)
            ->load(['userOne', 'userTwo']);

        return response()->json([
            'data' => new ConversationResource($conversation),
        ]);
    }

    public function messages(Request $request, string $locale, Conversation $conversation): JsonResponse
    {
        $this->authorizeConversation($request, $conversation);

        $messages = $conversation->messages()
            ->with('sender')
            ->latest('id')
            ->paginate(30);

        Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        
            
        return response()->json([
            'data' => MessageResource::collection($messages->getCollection()->reverse()->values()),
            'pagination' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function send(StoreMessageRequest $request, string $locale, string $friendToken): JsonResponse
    {
        $friend = User::query()
            ->where('public_token', $friendToken)
            ->firstOrFail();

        abort_unless($this->areFriends($request->user()->id, $friend->id), 403);

        $conversation = $this->getOrCreateConversation($request->user()->id, $friend->id);

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('messages', 'public');
        }

        $message = Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $request->user()->id,
            'body' => $request->input('body'),
            'image_path' => $imagePath,
        ])->load('sender');

        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'message' => 'Message sent.',
            'data' => new MessageResource($message),
            'conversation' => new ConversationResource($conversation->load(['userOne', 'userTwo'])),
        ], 201);
    }

    private function getOrCreateConversation(int $userId, int $friendId): Conversation
    {
        $userOneId = min($userId, $friendId);
        $userTwoId = max($userId, $friendId);

        return Conversation::query()->firstOrCreate([
            'user_one_id' => $userOneId,
            'user_two_id' => $userTwoId,
        ]);
    }

    private function authorizeConversation(Request $request, Conversation $conversation): void
    {
        abort_unless(
            $conversation->user_one_id === $request->user()->id
            || $conversation->user_two_id === $request->user()->id,
            403
        );
    }

    private function areFriends(int $userId, int $friendId): bool
    {
        return Friendship::query()
            ->where('user_id', $userId)
            ->where('friend_id', $friendId)
            ->exists();
    }

    public function unread(Request $request, string $locale): JsonResponse
    {
        $user = $request->user();

        $conversationIds = Conversation::query()
            ->where('user_one_id', $user->id)
            ->orWhere('user_two_id', $user->id)
            ->pluck('id');

        $tokens = Message::query()
            ->whereIn('conversation_id', $conversationIds)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->with('sender:id,public_token')
            ->get()
            ->pluck('sender.public_token')
            ->filter()
            ->unique()
            ->values();

        return response()->json([
            'data' => $tokens,
        ]);
    }
}