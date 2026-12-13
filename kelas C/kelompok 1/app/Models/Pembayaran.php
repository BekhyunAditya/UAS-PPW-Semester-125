<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_pembayaran',
        'id_booking',
        'gateway',
        'transaction_id',
        'qris_method',
        'fee_by',
        'amount',
        'total_amount',
        'credit_amount',
        'admin_fee',
        'qr_url',
        'qris_image',
        'payment_url',
        'status',
        'is_test',
        'paid_at',
        'expired_at',
        'raw_response',
    ];

    protected $casts = [
        'amount' => 'integer',
        'total_amount' => 'integer',
        'credit_amount' => 'integer',
        'admin_fee' => 'integer',
        'is_test' => 'boolean',
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
        'raw_response' => 'array',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'id_booking', 'id_booking');
    }
}
