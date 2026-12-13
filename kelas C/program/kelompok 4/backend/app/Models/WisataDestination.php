<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WisataDestination extends Model
{
    protected $table = 'wisata_destinations';

    protected $fillable = [
        'partner_id',
        'slug',
        'name',
        'description',
        'location',
        'region',
        'ticket_price',
        'open_hours',
        'image_url',
        'facilities_json',
        'featured',
        'status',
        'verified_by_admin_id',
    ];

    protected $casts = [
        'ticket_price' => 'float',
        'featured' => 'boolean',
        'facilities_json' => 'array',
    ];

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'wisata_id');
    }
}
