<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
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
            'message' => $this->message,
            'receiver' => [
                'id' => $this->userAsReceiver->id,
                'firstname' => $this->userAsReceiver->firstname,
                'lastname' => $this->userAsReceiver->lastname,
                'dp' => $this->userAsReceiver->dp,
            ],
            'created_at' => $this->created_at->diffForHumans(),
            'sender' => [
                'id' => $this->userAsSender->id,
                'firstname' => $this->userAsSender->firstname,
                'lastname' => $this->userAsSender->lastname,
                'dp' => $this->userAsSender->dp,
            ],
            'type' => $this->type,
            'is_send_by_me' => $request->user()->id === $this->sender_id
        ];
    }
}
