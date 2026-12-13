<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'name',
        'category',
        'stock',
        'min_stock',
        'unit',
        'cost_price',
        'selling_price',
    ];
}