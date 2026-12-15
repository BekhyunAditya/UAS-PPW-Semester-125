<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lecturer extends Model
{
    protected $primaryKey = 'lecturer_code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'lecturer_code',
        'name',
    ];

    public function academicSchedules(): HasMany
    {
        return $this->hasMany(AcademicSchedule::class, 'lecturer_code', 'lecturer_code');
    }
}
