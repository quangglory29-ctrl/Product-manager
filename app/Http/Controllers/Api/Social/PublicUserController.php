<?php

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaginationResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\UserPayload;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Http\Resources\FriendResource;

class PublicUserController extends Controller
{
    public function show(Request $request, string $locale ,string $token)
    {
        $user = User::query()->where('public_token', $token)->firstOrFail();

        return response()->json([
            'data' => array_merge(
                (new UserPayload($user))->resolve(),
                ['friend_state' => $this->friendStatus($request->user(), $user)]
            ),
        ]);
    }

    public function posts(Request $request, string $locale, string $token): JsonResponse
    {
        $user = User::query()->where('public_token', $token)->firstOrFail();

        $posts = Post::query()->with('user')->where('user_id', $user->id)->latest('id')->paginate(10);

        return response()->json([
            'data' => PostResource::collection($posts->getCollection()),
            'pagination' => new PaginationResource($posts),
        ]);
    }

    public function friends(Request $request, string $locale, string $token): JsonResponse
    {
        $user = User::query()->where('public_token', $token)->firstOrFail();

        return response()->json([
            'data' => FriendResource::collection($user->friends()->get()),
            'message' => 'Friends list will be implemented in Phase 3.',
        ]);
    }

    private function friendStatus(User $viewer, User $target): array
    {
        if ($viewer->id === $target->id) {
            return ['status' => 'self', 'request_id' => null];
        }

        $isFriend = Friendship::query()
            ->where('user_id', $viewer->id)
            ->where('friend_id', $target->id)
            ->exists();

        if ($isFriend) {
            return ['status' => 'friends', 'request_id' => null];
        }

        $sent = FriendRequest::query()
            ->where('sender_id', $viewer->id)
            ->where('receiver_id', $target->id)
            ->where('status', FriendRequest::STATUS_PENDING)
            ->first();

        if ($sent) {
            return ['status' => 'pending_sent', 'request_id' => $sent->id];
        }

        $received = FriendRequest::query()
            ->where('sender_id', $target->id)
            ->where('receiver_id', $viewer->id)
            ->where('status', FriendRequest::STATUS_PENDING)
            ->first();

        if ($received) {
            return ['status' => 'pending_received', 'request_id' => $received->id];
        }

        return ['status' => 'none', 'request_id' => null];
    }
}
