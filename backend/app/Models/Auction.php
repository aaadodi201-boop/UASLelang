<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Auction extends Model
{
    protected $fillable = [

        'user_id',

        'title',

        'description',

        'starting_price',

        'current_price',

        'end_time',

        'status'
    ];

    protected $casts = [

        'end_time' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bids()
    {
        return $this->hasMany(Bid::class);
    }
    public function winner()
{
    return $this->belongsTo(
        User::class,
        'winner_id'
    );
}
}