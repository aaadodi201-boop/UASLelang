<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel(

'auction.{auctionId}',

function($user,$auctionId){

return true;

}

);
Broadcast::channel(

'user.{userId}',

function($user,$userId){

return $user->id
== $userId;

});