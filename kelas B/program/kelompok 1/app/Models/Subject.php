<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $primaryKey = 'subject_code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'subject_code',
        'name',
    ];

    public function pjs(): HasMany
    {
        return $this->hasMany(Pj::class, 'subject_code', 'subject_code');
    }

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'subject_code', 'subject_code');
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class, 'subject_code', 'subject_code');
    }
}
