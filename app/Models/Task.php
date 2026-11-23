<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'title',
        'course_name',
        'deadline',
        'estimated_minutes',
        'remaining_minutes',
        'work_type',
        'priority',
        'notes',
        'status',
    ];

     protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'estimated_minutes' => 'integer',
            'remaining_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scheduleBlocks(): HasMany
    {
        return $this->hasMany(ScheduleBlock::class);
    }

    public function focusSessions(): HasMany
    {
        return $this->hasMany(FocusSession::class);
    }
}
