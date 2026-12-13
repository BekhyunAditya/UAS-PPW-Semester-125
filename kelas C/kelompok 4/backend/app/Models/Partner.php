<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'user_id',
        'company_name',
        'verify_status',
        'verified_by_admin_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function hotels()
    {
        return $this->hasMany(Hotel::class);
    }

    public function wisataDestinations()
    {
        return $this->hasMany(WisataDestination::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }
}
