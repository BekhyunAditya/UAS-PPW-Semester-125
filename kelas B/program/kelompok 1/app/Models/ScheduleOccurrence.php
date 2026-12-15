<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleOccurrence extends Model
{
    public const STATUS_PENDING_CONFIRMATION = 'PENDING_CONFIRMATION';

    public const STATUS_CONFIRMED = 'CONFIRMED';

    public const STATUS_AVAILABLE = 'AVAILABLE';

    public const STATUS_RESERVED = 'RESERVED';

    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'academic_schedule_id',
        'room_code',
        'occurrence_date',
        'start_time',
        'end_time',
        'status',
        'confirmed_by',
        'confirmed_at',
        'confirmation_deadline',
    ];

    protected function casts(): array
    {
        return [
            'occurrence_date' => 'date:Y-m-d',
            'confirmed_at' => 'datetime',
            'confirmation_deadline' => 'datetime',
        ];
    }

    public function academicSchedule(): BelongsTo
    {
        return $this->belongsTo(AcademicSchedule::class, 'academic_schedule_id', 'id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_code', 'room_code');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by', 'id');
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class, 'occurrence_id', 'id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('occurrence_date', $date);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    // Public schedule must not expose pending, rejected or cancelled independent requests.
    public function scopePublicVisible(Builder $query): Builder
    {
        return $query->where('status', '<>', self::STATUS_CANCELLED)
            ->where(fn (Builder $q) => $q->whereNotNull('academic_schedule_id')
                ->orWhereHas('bookingRequests', fn (Builder $b) => $b->where('status', BookingRequest::STATUS_APPROVED)));
    }
}
