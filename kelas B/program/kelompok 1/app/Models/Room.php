<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $primaryKey = 'room_code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'room_code',
        'type',
        'building',
        'floor',
        'capacity',
        'facilities',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'floor' => 'integer',
            'facilities' => 'array',
        ];
    }

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'room_code', 'room_code');
    }

    public function scheduleOccurrences(): HasMany
    {
        return $this->hasMany(ScheduleOccurrence::class, 'room_code', 'room_code');
    }
}
