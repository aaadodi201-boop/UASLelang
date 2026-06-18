<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Auction;
use App\Events\AuctionEnded;
use App\Events\WinnerDeclared;

class CloseAuctionCommand extends Command
{
    protected $signature = 'auction:close';

    protected $description = 'Activate scheduled auctions and close expired auctions';

    public function handle(): int
    {
        // Transition scheduled → active when start_time has passed
        Auction::where('status', 'scheduled')
            ->where('start_time', '<=', now())
            ->update(['status' => 'active']);

        // Close active auctions whose end_time has passed
        $expired = Auction::where('status', 'active')
            ->where('end_time', '<=', now())
            ->get();

        foreach ($expired as $auction) {
            $winner = $auction->bids()->orderByDesc('amount')->first();

            $auction->update([
                'status'    => 'ended',
                'winner_id' => $winner?->user_id,
            ]);

            $auction->load('winner');

            // Broadcast to ALL viewers on the public auction channel
            broadcast(new AuctionEnded($auction));

            // Also notify the winner personally via their private channel
            if ($winner) {
                broadcast(new WinnerDeclared($auction));
            }
        }

        $this->info('Auction statuses updated.');

        return self::SUCCESS;
    }
}
