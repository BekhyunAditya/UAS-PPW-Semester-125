<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Products extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'id_product';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_product',
        'name_product',
        'description',
        'product_price',
        'img_product',
        'category',
        'status',
        'is_available',
        'cost_price',
    ];

    public function orderDetails(): HasMany
    {
        return $this->hasMany(order_details::class, 'id_product', 'id_product');
    }
}