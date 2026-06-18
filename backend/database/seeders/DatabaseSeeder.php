<?php

namespace Database\Seeders;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo seller account
        $seller = User::firstOrCreate(
            ['email' => 'penjual@demo.com'],
            [
                'name'     => 'Penjual Demo',
                'password' => Hash::make('password'),
            ]
        );

        // Demo bidder account
        $bidder = User::firstOrCreate(
            ['email' => 'penawar@demo.com'],
            [
                'name'     => 'Penawar Demo',
                'password' => Hash::make('password'),
            ]
        );

        // Demo active auction
        $auction = Auction::firstOrCreate(
            ['title' => 'Lukisan Kamen Rider (Demo)'],
            [
                'user_id'        => $seller->id,
                'description'    => 'Lukisan orignal bergaya kolektor. Kondisi sangat baik, tanpa cacat.',
                'starting_price' => 500000,
                'bid_increment'  => 50000,
                'current_price'  => 500000,
                'end_time'       => now()->addDays(2),
                'status'         => 'active',
            ]
        );

        // Demo scheduled auction
        Auction::firstOrCreate(
            ['title' => 'Patung Barong Bali Antik (Demo)'],
            [
                'user_id'        => $seller->id,
                'description'    => 'Patung barong asli bali berumur 50 tahun. Dibuat oleh pengrajin terkenal di Gianyar.',
                'starting_price' => 2000000,
                'bid_increment'  => 200000,
                'current_price'  => 2000000,
                'start_time'     => now()->addHours(2),
                'end_time'       => now()->addDays(5),
                'status'         => 'scheduled',
            ]
        );

        // Seed a starting bid from bidder on the active auction
        if ($auction->bids()->count() === 0) {
            Bid::create([
                'auction_id' => $auction->id,
                'user_id'    => $bidder->id,
                'amount'     => 550000,
            ]);
            $auction->update(['current_price' => 550000]);
        }
    }
}
