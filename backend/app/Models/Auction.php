<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Auction extends Model
{
    protected $fillable = [
        'user_id',
        'winner_id',
        'title',
        'description',
        'starting_price',
        'bid_increment',
        'current_price',
        'start_time',
        'end_time',
        'status',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time'   => 'datetime',
        'starting_price' => 'decimal:2',
        'bid_increment'  => 'decimal:2',
        'current_price'  => 'decimal:2',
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
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function hasStarted(): bool
    {
        if ($this->start_time === null) {
            return true;
        }
        return $this->start_time->isPast();
    }
}
