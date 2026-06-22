<?php

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaginationResource;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request, string $locale): JsonResponse
    {
        $user = $request->user();
        $friendIds = $user ? $user->friends()->pluck('users.id')->all() : [];
        $visibleUserIds = $user ? array_merge([$user->id], $friendIds) : [];

        $posts = Post::query()
            ->with('user')
            ->when($user, fn ($query) => $query->whereIn('user_id', $visibleUserIds))
            ->latest('id')
            ->paginate(10);

        return response()->json([
            'data' => PostResource::collection($posts->getCollection()),
            'pagination' => new PaginationResource($posts),
        ]);
    }

    public function store(Request $request, string $locale): JsonResponse
    {
        $data = $request->validate([
            'content' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if (blank($data['content'] ?? null) && ! $request->hasFile('image')) {
            return response()->json([
                'message' => 'Please enter content or upload an image.',
            ], 422);
        }

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('posts', 'public');
        }

        $post = Post::query()->create([
            'user_id' => $request->user()->id,
            'content' => $data['content'] ?? null,
            'image_path' => $imagePath,
        ])->load('user');

        return response()->json([
            'message' => 'Post created successfully.',
            'data' => new PostResource($post),
        ], 201);
    }
}
