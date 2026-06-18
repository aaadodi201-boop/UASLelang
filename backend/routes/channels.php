<?php

use Illuminate\Support\Facades\Broadcast;

// Private auction channel — authenticated users subscribe for live bid updates
Broadcast::channel('auction.{auctionId}', function ($user, $auctionId) {
    return true; // Any authenticated user may watch any auction
});

// Private personal channel — outbid notifications and winner announcement
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
