<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBidRequest;
use App\Models\Auction;
use App\Models\Bid;
use App\Events\BidPlaced;
use App\Events\OutbidNotification;
use Illuminate\Support\Facades\DB;

class BidController extends Controller
{
    public function store(StoreBidRequest $request, Auction $auction)
    {
        // Rule 3 & 4: Only accept bids when auction is active
        if ($auction->status !== 'active') {
            return response()->json([
                'message' => 'Lelang tidak sedang aktif.',
            ], 422);
        }

        // Rule 3: Check time window
        if (now()->lt($auction->start_time ?? now()->subSecond())) {
            return response()->json([
                'message' => 'Lelang belum dimulai.',
            ], 422);
        }

        if (now()->gt($auction->end_time)) {
            return response()->json([
                'message' => 'Waktu lelang telah berakhir.',
            ], 422);
        }

        // Rule 2: Bidder cannot bid on their own auction
        if ($auction->user_id === auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak dapat menawar pada lelang milik Anda sendiri.',
            ], 422);
        }

        // Use DB transaction with lock to prevent race conditions (Note 9.3.3)
        $result = DB::transaction(function () use ($request, $auction) {
            // Lock the auction row
            $auction = Auction::lockForUpdate()->findOrFail($auction->id);

            // Rule 1: Bid must be >= current_price + bid_increment
            $minBid = (float) $auction->current_price + (float) $auction->bid_increment;
            if ((float) $request->amount < $minBid) {
                return [
                    'error' => true,
                    'message' => "Penawaran harus minimal " . number_format($minBid, 0, ',', '.'),
                ];
            }

            // Find previous highest bidder to notify (outbid)
            $previousHighestBid = $auction->bids()
                ->orderByDesc('amount')
                ->first();

            // Create the new bid
            $bid = Bid::create([
                'auction_id' => $auction->id,
                'user_id'    => auth()->id(),
                'amount'     => $request->amount,
            ]);

            // Update current price
            $auction->update(['current_price' => $request->amount]);

            $bid->load('user');

            return [
                'error'              => false,
                'bid'                => $bid,
                'auction'            => $auction->fresh(),
                'previousHighestBid' => $previousHighestBid,
            ];
        });

        if ($result['error']) {
            return response()->json(['message' => $result['message']], 422);
        }

        $bid     = $result['bid'];
        $auction = $result['auction'];
        $prev    = $result['previousHighestBid'];

        // Notify previously outbid user via private channel
        if ($prev && $prev->user_id !== auth()->id()) {
            broadcast(new OutbidNotification($prev->user_id, $auction->id));
        }

        // Broadcast new bid to all viewers on public auction channel
        broadcast(new BidPlaced($auction, $bid));

        return response()->json([
            'message' => 'Bid berhasil',
            'data'    => $bid,
        ]);
    }
}
