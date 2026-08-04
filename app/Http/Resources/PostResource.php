<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Carbon::setLocale('si');
        return [
            'id' => $this->id,
            'content' => $this->content,
            'attachment' => $this->attachment,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at->diffForHumans(),
            'updated_at' => $this->updated_at->diffForHumans(),
            'comments_count' => $this->comments_count,
            //pluck for specific value
            'liked_by_users' => $this->likedByUsers->map(function ($user) {
                return ['id' => $user->id];
            }),
            'liked_by_users_count' => $this->liked_by_users_count,
            'user' => [
                'id' => $this->user->id,
                'username' => $this->user->username,
                'firstname' => $this->user->firstname,
                'lastname' => $this->user->lastname,
                'email' => $this->user->email,
                'dp' => $this->user->dp,
                'email_verified' => $this->user->email_verified,
            ],
        ];
    }
}
