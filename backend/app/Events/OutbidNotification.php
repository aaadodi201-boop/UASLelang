<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

use Illuminate\Foundation\Events\Dispatchable;

class OutbidNotification
implements ShouldBroadcast
{
    use Dispatchable;

    public $userId;

    public $auctionId;

    public function __construct(
        $userId,
        $auctionId
    )
    {
        $this->userId=$userId;

        $this->auctionId=$auctionId;
    }

    public function broadcastOn()
    {
        return new PrivateChannel(

            'user.'.$this->userId

        );
    }

    public function broadcastAs()
    {
        return 'outbid.notification';
    }

    public function broadcastWith()
    {
        return [

            'auction_id'=>$this->auctionId,

            'message'=>'Bid anda dikalahkan'
        ];
    }
}