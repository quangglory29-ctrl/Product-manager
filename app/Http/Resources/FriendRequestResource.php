<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FriendRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'created_at' => optional($this->created_at)?->toISOString(),
            'sender' => new FriendResource($this->whenLoaded('sender')),
            'receiver' => new FriendResource($this->whenLoaded('receiver')),
        ];
    }
}
