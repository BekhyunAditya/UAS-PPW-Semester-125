<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    protected $fillable = [
        'booking_code',
        'customer_id',
        'item_type',
        'room_id',
        'wisata_id',
        'voucher_id',
        'check_in',
        'check_out',
        'guests',
        'notes',
        'subtotal',
        'discount_amount',
        'service_fee',
        'total_price',
        'status',
        'hold_expires_at',
    ];

    protected $casts = [
        'check_in' => 'date:Y-m-d',
        'check_out' => 'date:Y-m-d',
        'guests' => 'integer',
        'subtotal' => 'float',
        'discount_amount' => 'float',
        'service_fee' => 'float',
        'total_price' => 'float',
        'hold_expires_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function wisata()
    {
        return $this->belongsTo(WisataDestination::class, 'wisata_id');
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function scopeActiveHold($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('status', ['paid', 'confirmed', 'checked_in', 'completed'])
                ->orWhere(function ($pq) {
                    $pq->where('status', 'pending')
                        ->where(function ($hq) {
                            $hq->whereNull('hold_expires_at')
                                ->orWhere('hold_expires_at', '>', now());
                        });
                });
        });
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }
}
