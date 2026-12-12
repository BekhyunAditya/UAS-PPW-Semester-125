<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class custom_options extends Model
{
    protected $table = 'custom_options';

    protected $primaryKey = 'id_custom';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_custom',
        'option_category',
        'flower_category',
        'custom_name',
        'description',
        'custom_price',
        'img_option',
        'is_available',
        'cost_price',
        'discount_percent',
        'stock',
        'min_stock',
        'unit',
    ];

    public function orderDetails(): HasMany
    {
        return $this->hasMany(
            order_details::class,
            'id_custom',
            'id_custom'
        );
    }
}
