<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    protected $table = 'hotels';

    protected $fillable = [
        'partner_id',
        'slug',
        'property_type',
        'name',
        'description',
        'address',
        'city',
        'region',
        'bedrooms',
        'max_guests',
        'featured',
        'status',
        'verified_by_admin_id',
    ];

    protected $casts = [
        'bedrooms' => 'integer',
        'max_guests' => 'integer',
        'featured' => 'boolean',
    ];

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function photos()
    {
        return $this->hasMany(HotelPhoto::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function primaryPhoto()
    {
        return $this->hasOne(HotelPhoto::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'hotel_facilities', 'hotel_id', 'facility_id');
    }
}
