<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Orders extends Model
{
    protected $table = 'orders';
    protected $primaryKey = 'id_order';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_order', 'id_user', 'order_type', 'fulfillment_method',
        'delivery_address', 'recipient_name', 'recipient_phone',
        'tracking_number',
        'status', 'payment_status', 'payment_method',
        'snap_token', 'payment_reference',
        'total_price', 'shipping_cost', 'order_date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'id_user', 'id_user');
    }

    public function details(): HasMany
    {
        return $this->hasMany(order_details::class, 'id_order', 'id_order');
    }
}