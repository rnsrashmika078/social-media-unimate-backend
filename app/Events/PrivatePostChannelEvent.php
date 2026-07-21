<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PrivatePostChannelEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */

    public $message;
    public $postId;
    public   $sender;
    public $type;
    public function __construct($message,  $postId, $sender, $type)
    {
        $this->message = $message;
        $this->postId = $postId;
        $this->sender = $sender;
        $this->type = $type;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('private-social-channel.post.' . $this->postId),

        ];
    }
    public function broadcastAs(): string
    {
        return 'PrivatePostChannelEvent';
    }
}
