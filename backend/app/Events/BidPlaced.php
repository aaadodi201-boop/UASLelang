<?php

namespace App\Events;

use App\Models\Auction;
use App\Models\Bid;

use Illuminate\Broadcasting\Channel;

use Illuminate\Broadcasting\InteractsWithSockets;

use Illuminate\Broadcasting\PrivateChannel;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

use Illuminate\Foundation\Events\Dispatchable;

use Illuminate\Queue\SerializesModels;

class BidPlaced implements ShouldBroadcast
{
    use Dispatchable,
        InteractsWithSockets,
        SerializesModels;

    public $auction;

    public $bid;

    public function __construct(
        Auction $auction,
        Bid $bid
    )
    {
        $this->auction = $auction;

        $this->bid = $bid;
    }

    public function broadcastOn()
    {
        return new Channel(
            'auction.'.$this->auction->id
        );
    }

    public function broadcastAs()
    {
        return 'bid.placed';
    }

    public function broadcastWith()
    {
        return [

            'auction_id' => $this->auction->id,

            'current_price' => $this->auction->current_price,

            'bid' => [

                'user' => $this->bid->user->name,

                'amount' => $this->bid->amount
            ]
        ];
    }
}