<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\Auction;

use App\Models\Bid;

use App\Events\BidPlaced;

use Illuminate\Http\Request;

class BidController extends Controller
{
    public function store(
        Request $request,
        Auction $auction
    )
    {
        $request->validate([

            'amount' => 'required|numeric'
        ]);

        if($auction->status=='closed')
        {
            return response()->json([

                'message'=>'Lelang ditutup'

            ],422);
        }

        if(
            $request->amount
            <=
            $auction->current_price
        )
        {
            return response()->json([

                'message'=>'Bid harus lebih tinggi'

            ],422);
        }
$lastBid = $auction
            ->bids()
            ->latest()
            ->first();

if(
   $lastBid &&
   $lastBid->user_id
   != auth()->id()
)
{
   broadcast(

      new OutbidNotification(

         $lastBid->user_id,

         $auction->id

      )

   );
}
        $bid = Bid::create([

            'auction_id'=>$auction->id,

            'user_id'=>auth()->id(),

            'amount'=>$request->amount
        ]);

        $auction->update([

            'current_price'=>$request->amount
        ]);

        $bid->load('user');

        broadcast(
            new BidPlaced(
                $auction,
                $bid
            )
        );

        return response()->json([

            'message'=>'Bid berhasil',

            'data'=>$bid
        ]);
    }
}