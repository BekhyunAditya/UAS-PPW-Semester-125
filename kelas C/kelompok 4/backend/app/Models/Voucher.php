<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory;

    protected $table = 'vouchers';

    protected $fillable = [
        'code',
        'title',
        'subtitle',
        'discount_type',
        'discount',
        'max_discount',
        'min_booking',
        'start_date',
        'end_date',
        'status',
        'created_by_id',
    ];

    protected $casts = [
        'discount' => 'float',
        'max_discount' => 'float',
        'min_booking' => 'float',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function validateUsage(float $subtotal): ?string
    {
        if ($this->status !== 'active') {
            return 'Voucher sudah tidak aktif.';
        }

        $today = Carbon::today();

        if ($this->start_date && $today->lt($this->start_date)) {
            return 'Voucher belum berlaku.';
        }

        if ($this->end_date && $today->gt($this->end_date)) {
            return 'Voucher sudah kedaluwarsa.';
        }

        if ($subtotal < (float) $this->min_booking) {
            return 'Minimal transaksi untuk voucher ini adalah Rp ' . number_format((float) $this->min_booking, 0, ',', '.');
        }

        return null;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discount_type === 'percent') {
            $discount = $subtotal * ((float) $this->discount / 100);
            if ($this->max_discount !== null && (float) $this->max_discount > 0) {
                $discount = min($discount, (float) $this->max_discount);
            }
        } else {
            $discount = (float) $this->discount;
        }

        return round(min($discount, $subtotal), 0);
    }
}
