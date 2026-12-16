<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class order_details extends Model
{
    protected $table = 'order_details';
    protected $primaryKey = 'id_detail';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_detail', 'id_order', 'id_product', 'id_custom',
        'item_qty', 'item_price', 'custom_notes',
        'greeting_template', 'greeting_message',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Orders::class, 'id_order', 'id_order');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'id_product', 'id_product');
    }

    public function customOption(): BelongsTo
    {
        return $this->belongsTo(custom_options::class, 'id_custom', 'id_custom');
    }
}