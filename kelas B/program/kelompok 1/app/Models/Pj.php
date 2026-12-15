<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pj extends Model
{
    protected $table = 'pj';

    protected $primaryKey = 'pj_code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'pj_code',
        'user_id',
        'subject_code',
        'effective_from',
        'effective_to',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_code', 'subject_code');
    }

    public function scopeActiveOn(Builder $query, ?string $date = null): Builder
    {
        $date ??= now()->toDateString();

        return $query->whereDate('effective_from', '<=', $date)->where(function (Builder $q) use ($date) {
            $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
        });
    }
}
