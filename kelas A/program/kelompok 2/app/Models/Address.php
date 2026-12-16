<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $table = 'addresses';
    protected $fillable = ['id_user', 'label', 'recipient', 'phone', 'address', 'shipping', 'is_primary'];
}