<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $table = 'carts';
    protected $fillable = ['id_user', 'item_type', 'id_product', 'name', 'price', 'img', 'qty', 'notes'];

    public function product()
    {
        return $this->belongsTo(Products::class, 'id_product', 'id_product');
    }
}