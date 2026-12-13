<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';

    protected $fillable = [
        'booking_id',
        'midtrans_order_id',
        'midtrans_transaction_id',
        'payment_ref',
        'amount',
        'method',
        'payment_type',
        'status',
        'transaction_status',
        'fraud_status',
        'snap_token',
        'pay_date',
        'payment_time',
    ];

    protected $casts = [
        'amount' => 'float',
        'pay_date' => 'datetime',
        'payment_time' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
