<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvailabilityWeekly extends Model
{
    protected $table = 'availability_weekly';

    protected $fillable = [
        'day_of_week',
        'start_time',
        'end_time',
    ];

    public static function getDays(): array
    {
        return ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
