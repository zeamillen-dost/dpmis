<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AgendaUpdated
{
   use Dispatchable, SerializesModels;

    public string $slug;
    public array $payload;

    public function __construct(string $slug, array $payload)
    {
        $this->slug = $slug;
        $this->payload = $payload;
    }

    // Public, non-auth channel like: agendas.current
    public function broadcastOn(): Channel
    {
        return new Channel("agendas.{$this->slug}");
    }

    // Event name on the client
    public function broadcastAs(): string
    {
        return 'AgendaUpdated';
    }

    // Data delivered to the client
    public function broadcastWith(): array
    {
        return [
            'slug'    => $this->slug,
            'payload' => $this->payload,
        ];
    }

}
