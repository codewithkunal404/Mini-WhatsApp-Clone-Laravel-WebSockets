<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;


class MessageRead implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $senderId;
    public $receiverId;

    public function __construct($senderId, $receiverId)
    {
        $this->senderId = $senderId;
        $this->receiverId = $receiverId;
    }

    public function broadcastOn()
    {
        // Notify the sender that receiver read their messages
        return new Channel('read-status.' . $this->senderId);
    }

    public function broadcastWith()
    {
        return [
            'senderId' => $this->senderId,
            'receiverId' => $this->receiverId,
        ];
    }
}