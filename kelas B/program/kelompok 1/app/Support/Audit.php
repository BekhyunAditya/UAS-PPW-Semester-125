<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    // Allowlist: jangan pernah menyalin password, token, email atau nomor telepon ke log.
    private const FIELDS = ['name', 'role', 'room_code', 'subject_code', 'lecturer_code', 'pj_code', 'user_id',
        'day_of_week', 'effective_from', 'effective_to', 'occurrence_date', 'start_time', 'end_time',
        'academic_schedule_id', 'status', 'confirmed_by', 'confirmed_at', 'confirmation_deadline',
        'occurrence_id', 'requested_by', 'reviewed_by', 'reviewed_at', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'rejection_reason',
        'type', 'building', 'floor', 'capacity', 'facilities', 'changed_fields'];

    public static function record(string $action, string $type, $id, ?array $before = null, ?array $after = null, ?User $actor = null): void
    {
        $actor ??= auth()->user();
        AuditLog::create([
            'actor_id' => $actor?->id, 'actor_name' => $actor?->name ?? 'Sistem',
            'action' => $action, 'object_type' => $type, 'object_id' => (string) $id,
            'before' => $before === null ? null : array_intersect_key($before, array_flip(self::FIELDS)),
            'after' => $after === null ? null : array_intersect_key($after, array_flip(self::FIELDS)),
            'created_at' => now(),
        ]);
    }

    public static function observe(string $class): void
    {
        $class::created(function (Model $model) {
            if (auth()->check()) {
                self::record('CREATE', class_basename($model), $model->getKey(), null, $model->getAttributes());
            }
        });
        $class::updated(function (Model $model) {
            $changed = array_values(array_diff(array_keys($model->getChanges()), ['updated_at', 'password', 'remember_token']));
            if (auth()->check() && $changed) {
                self::record('UPDATE', class_basename($model), $model->getKey(), $model->getRawOriginal(), $model->getAttributes() + ['changed_fields' => $changed]);
            }
        });
        $class::deleted(function (Model $model) {
            if (auth()->check()) {
                self::record('DELETE', class_basename($model), $model->getKey(), $model->getAttributes());
            }
        });
    }
}
