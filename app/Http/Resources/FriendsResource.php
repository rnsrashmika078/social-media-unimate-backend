<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FriendsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sender_id' => $this->sender_id,
            'receiver_id' => $this->receiver_id,
            'receiver' => [
                'id' => $this->receiver->id,
                'firstname' => $this->receiver->firstname,
                'lastname' => $this->receiver->lastname,
                'dp' => $this->receiver->dp,
            ],
            'status' => $this->status,
            'sender' => [
                'id' => $this->sender->id,
                'firstname' => $this->sender->firstname,
                'lastname' => $this->sender->lastname,
                'dp' => $this->sender->dp,
            ],
            'is_send_by_me' => $request->user()->id === $this->sender_id,
        ];
    }
}
