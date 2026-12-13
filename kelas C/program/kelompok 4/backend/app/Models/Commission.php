<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    protected $fillable = [
        'booking_id',
        'partner_id',
        'commission_rate',
        'earnings_amount',
        'platform_share',
    ];

    protected $casts = [
        'commission_rate' => 'float',
        'earnings_amount' => 'float',
        'platform_share' => 'float',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }
}
