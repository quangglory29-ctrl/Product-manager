<?php

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Http\Resources\FriendRequestResource;
use App\Http\Resources\FriendResource;
use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendController extends Controller
{
    public function incoming(Request $request, string $locaLe): JsonResponse
    {
        $incomingFriendRequests = FriendRequest::query()
            ->with('sender')
            ->where('receiver_id', $request->user()->id)
            ->where('status', FriendRequest::STATUS_PENDING)
            ->latest('id')
            ->get();

        return response()->json([
            'data' => FriendRequestResource::collection($incomingFriendRequests),
        ]);
    }

    public function friends(Request $request): JsonResponse
    {
        return response()->json([
            'data' => FriendResource::collection($request->user()->friends()->get())
        ]);
    }

    public function send(Request $request, string $locale, string $token)
    {
        $receiver = User::query()->where('public_token', $token)->firstOrFail();
        $sender = $request->user();

        if ($receiver->id === $sender->id){
            return response()->json(['message' => 'You cannot add yourself.'], 422);
        }

        if ($this->areFriend($sender->id, $receiver->id)){
            return response()->json(['message' => 'Already friends.'], 422);
        }

        $existingFriendRequest = FriendRequest::query()
            ->where(function ($query) use ($sender, $receiver){
                $query->where('sender_id', $sender->id)
                ->where('receiver_id', $receiver->id);
            })
            ->orWhere(function ($query) use($sender, $receiver) {
                $query->where('sender_id', $receiver->id)
                ->where('receiver_id', $sender->id);
            })->latest('id')->first();

        if ($existingFriendRequest && $existingFriendRequest->status === FriendRequest::STATUS_PENDING){
            return response()->json([
                'message' => 'Friend request already pending.',
                'data' => new FriendRequestResource($existingFriendRequest->load(['sender', 'receiver'])),
            ], 422);
        }

        $friendRequest = FriendRequest::query()->updateOrCreate(
            ['sender_id' => $sender->id, 'receiver_id' => $receiver->id],
            ['status' => FriendRequest::STATUS_PENDING, 'responded_at' => null]
        );

        return response()->json([
            'message' => 'Friend request sent.',
            'data' => new FriendRequestResource($friendRequest->load(['sender', 'receiver'])),
        ], 201);
    }

    public function cancel(Request $request, string $locale, FriendRequest $friendRequest)
    {
        abort_unless($friendRequest->sender_id === $request->user()->id, 403);

        if ($friendRequest->status !== FriendRequest::STATUS_PENDING){
            return response()->json([
                'message' => 'Only pending requests can be canceled'
            ], 422);
        }

        $friendRequest->update([
            'status' => FriendRequest::STATUS_CANCELED,
            'responded_at' => now(),
        ]);

        return response()->json(['message' => 'Friend request canceled.']);
    }

    public function accept(Request $request, string $locale, FriendRequest $friendRequest)
    {
        abort_unless($friendRequest->receiver_id === $request->user()->id, 403);

        return DB::transaction(function () use($friendRequest){
            $friendRequest = FriendRequest::query()
                ->whereKey($friendRequest->id)
                ->lockForUpdate()
                ->firstOrFail();
        
        if ($friendRequest->status !== FriendRequest::STATUS_PENDING) {
                return response()->json([
                    'message' => 'This friend request is no longer pending.',
                ], 422);
            }

            Friendship::query()->firstOrCreate([
                'user_id' => $friendRequest->sender_id,
                'friend_id' => $friendRequest->receiver_id,
            ]);

            Friendship::query()->firstOrCreate([
                'user_id' => $friendRequest->receiver_id,
                'friend_id' => $friendRequest->sender_id,
            ]);

            $friendRequest->update([
                'status' => FriendRequest::STATUS_ACCEPTED,
                'responded_at' => now(),
            ]);

            return response()->json(['message' => 'Friend request accepted.']);
        
        });
    }

    public function reject(Request $request, string $locale, FriendRequest $friendRequest): JsonResponse
    {
        abort_unless($friendRequest->receiver_id === $request->user()->id, 403);

        if ($friendRequest->status !== FriendRequest::STATUS_PENDING) {
            return response()->json(['message' => 'This friend request is no longer pending.'], 422);
        }

        $friendRequest->update([
            'status' => FriendRequest::STATUS_REJECTED,
            'responded_at' => now(),
        ]);

        return response()->json(['message' => 'Friend request rejected.']);
    }

    public function unfriend(Request $request, string $locale, string $token): JsonResponse
    {
        $friend = User::query()->where('public_token', $token)->firstOrFail();
        $user = $request->user();

        Friendship::query()
            ->where('user_id', $user->id)
            ->where('friend_id', $friend->id)
            ->delete();

        Friendship::query()
            ->where('user_id', $friend->id)
            ->where('friend_id', $user->id)
            ->delete();

        return response()->json(['message' => 'Unfriended successfully.']);
    }

    public function areFriend(int $userId, int $friendId): bool
    {
        return Friendship::query()
            ->where('user_id', $userId)
            ->where('friend_id', $friendId)
            ->exists();
    }
}
