<?php

namespace App\Events;

use App\Models\Auction;
use App\Models\Bid;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BidPlaced implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Auction $auction,
        public Bid $bid
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('auction.' . $this->auction->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'bid.placed';
    }

    public function broadcastWith(): array
    {
        return [
            'auction_id'    => $this->auction->id,
            'highest_bid'   => $this->auction->current_price,
            'bids_count'    => $this->auction->bids()->count(),
            'ends_at'       => $this->auction->end_time,
            'bid' => [
                'id'     => $this->bid->id,
                'user'   => $this->bid->user->name,
                'amount' => $this->bid->amount,
                'time'   => $this->bid->created_at,
            ],
        ];
    }
}
