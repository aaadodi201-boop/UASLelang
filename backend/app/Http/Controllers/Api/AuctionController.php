<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Http\Requests\StoreAuctionRequest;

use App\Http\Requests\UpdateAuctionRequest;

use App\Models\Auction;

use Illuminate\Http\Request;

class AuctionController extends Controller
{
    // GET ALL
    public function index()
    {
        $auctions = Auction::with('user')
            ->latest()
            ->get();

        return response()->json($auctions);
    }

    // GET DETAIL
    public function show(Auction $auction)
    {
        return response()->json(

            $auction->load([
                'user',
                'bids.user'
            ])
        );
    }

    // CREATE
    public function store(StoreAuctionRequest $request)
    {
        $auction = Auction::create([

            'user_id' => auth()->id(),

            'title' => $request->title,

            'description' => $request->description,

            'starting_price' => $request->starting_price,

            'current_price' => $request->starting_price,

            'end_time' => $request->end_time,
        ]);

        return response()->json([

            'message' => 'Lelang berhasil dibuat',

            'data' => $auction

        ],201);
    }

    // UPDATE
    public function update(
        UpdateAuctionRequest $request,
        Auction $auction
    )
    {
        if ($auction->user_id !== auth()->id()) {

            return response()->json([

                'message' => 'Unauthorized'

            ],403);
        }

        $auction->update(

            $request->validated()
        );

        return response()->json([

            'message' => 'Lelang berhasil diupdate',

            'data' => $auction
        ]);
    }

    // DELETE
    public function destroy(
        Auction $auction
    )
    {
        if ($auction->user_id !== auth()->id()) {

            return response()->json([

                'message' => 'Unauthorized'

            ],403);
        }

        $auction->delete();

        return response()->json([

            'message' => 'Lelang berhasil dihapus'
        ]);
    }
}