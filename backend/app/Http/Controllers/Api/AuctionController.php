<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAuctionRequest;
use App\Http\Requests\UpdateAuctionRequest;
use App\Models\Auction;
use Illuminate\Http\Request;

class AuctionController extends Controller
{
    public function index()
    {
        $auctions = Auction::with(['user', 'bids'])
            ->latest()
            ->get();

        return response()->json($auctions);
    }

    public function myAuctions()
    {
        $auctions = Auction::with(['bids'])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return response()->json($auctions);
    }

    public function show(Auction $auction)
    {
        return response()->json(
            $auction->load(['user', 'bids.user', 'winner'])
        );
    }

    public function store(StoreAuctionRequest $request)
    {
        $startTime = $request->start_time ? now()->parse($request->start_time) : null;
        $status    = ($startTime && $startTime->isFuture()) ? 'scheduled' : 'active';

        $auction = Auction::create([
            'user_id'        => auth()->id(),
            'title'          => $request->title,
            'description'    => $request->description,
            'starting_price' => $request->starting_price,
            'bid_increment'  => $request->bid_increment,
            'current_price'  => $request->starting_price,
            'start_time'     => $startTime,
            'end_time'       => $request->end_time,
            'status'         => $status,
        ]);

        return response()->json([
            'message' => 'Lelang berhasil dibuat',
            'data'    => $auction,
        ], 201);
    }

    public function update(UpdateAuctionRequest $request, Auction $auction)
    {
        if ($auction->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow changes before the auction has started (rule 4.2.2)
        if ($auction->hasStarted()) {
            return response()->json([
                'message' => 'Lelang yang sudah dimulai tidak dapat diubah.',
            ], 422);
        }

        $data = $request->validated();

        // Recalculate status if start_time changes
        if (isset($data['start_time'])) {
            $startTime      = now()->parse($data['start_time']);
            $data['status'] = $startTime->isFuture() ? 'scheduled' : 'active';
        }

        $auction->update($data);

        return response()->json([
            'message' => 'Lelang berhasil diupdate',
            'data'    => $auction,
        ]);
    }

    public function destroy(Auction $auction)
    {
        if ($auction->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow deletion before the auction has started (rule 4.2.2)
        if ($auction->hasStarted()) {
            return response()->json([
                'message' => 'Lelang yang sudah dimulai tidak dapat dihapus.',
            ], 422);
        }

        $auction->delete();

        return response()->json(['message' => 'Lelang berhasil dihapus']);
    }
}
