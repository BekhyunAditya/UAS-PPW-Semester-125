<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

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
        $table = (new static)->getTable();
        $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'day_of_week'");

        if (!$column || !preg_match('/^enum\((.*)\)$/', $column->Type, $matches)) {
            return [];
        }

        return array_map(
            fn ($value) => trim($value, "'"),
            explode(',', $matches[1])
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
