<?php

namespace App\Events;

use App\Models\Auction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WinnerDeclared implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Auction $auction) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.' . $this->auction->winner_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'winner.declared';
    }

    public function broadcastWith(): array
    {
        return [
            'auction_id'  => $this->auction->id,
            'title'       => $this->auction->title,
            'final_price' => $this->auction->current_price,
        ];
    }
}
