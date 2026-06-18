<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\Auction;

use App\Events\WinnerDeclared;

class CloseAuctionCommand
extends Command
{
    protected $signature='auction:close';

    protected $description=
    'Close expired auction';

    public function handle()
    {
        $auctions = Auction::where(

            'status',

            'active'

        )

        ->where(

            'end_time',

            '<=',

            now()

        )

        ->get();

        foreach($auctions as $auction)
        {
            $winner = $auction
                ->bids()
                ->orderByDesc('amount')
                ->first();

            $auction->update([

                'status'=>'closed',

                'winner_id'=>

                $winner?->user_id
            ]);

            if($winner)
            {
                broadcast(

                    new WinnerDeclared(
                        $auction
                    )
                );
            }
        }

        return self::SUCCESS;
    }
}