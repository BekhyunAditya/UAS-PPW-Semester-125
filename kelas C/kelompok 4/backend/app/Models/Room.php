<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $table = 'rooms';

    protected $fillable = [
        'hotel_id',
        'room_name',
        'room_type',
        'base_price',
        'capacity',
    ];

    protected $casts = [
        'base_price' => 'float',
        'capacity' => 'integer',
    ];

    public function hotel()
    {
        return $this->belongsTo(Hotel::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function isAvailableForDates(string $checkIn, string $checkOut): bool
    {
        return !$this->bookings()
            ->activeHold()
            ->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn)
            ->exists();
    }
}
