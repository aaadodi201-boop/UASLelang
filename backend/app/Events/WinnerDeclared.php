<?php

namespace App\Events;

use App\Models\Auction;

use Illuminate\Broadcasting\PrivateChannel;

use Illuminate\Broadcasting\InteractsWithSockets;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

use Illuminate\Foundation\Events\Dispatchable;

use Illuminate\Queue\SerializesModels;

class WinnerDeclared implements ShouldBroadcast
{
    use Dispatchable,
        InteractsWithSockets,
        SerializesModels;

    public $auction;

    public function __construct(
        Auction $auction
    )
    {
        $this->auction = $auction;
    }

    public function broadcastOn()
    {
        return new PrivateChannel(

            'user.'.$this->auction->winner_id

        );
    }

    public function broadcastAs()
    {
        return 'winner.declared';
    }

    public function broadcastWith()
    {
        return [

            'auction_id'=>$this->auction->id,

            'title'=>$this->auction->title,

            'price'=>$this->auction->current_price
        ];
    }
}