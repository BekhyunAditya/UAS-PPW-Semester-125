<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MasterCodeUpdater
{
    /**
     * Memperbarui record master data (Subject, Lecturer, Room) termasuk perubahan kode opsional
     * secara transaksional, menjaga integritas relasi, dan mencatat riwayat audit.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<int, array{0: string, 1: string, 2: string}>  $fkChecks  [childTable, childColumn, parentTable]
     * @param  callable(Model): bool  $hasChildren
     */
    public static function update(
        string $modelClass,
        string $table,
        string $keyColumn,
        string $oldCode,
        array $data,
        array $fkChecks,
        callable $hasChildren,
    ): Model {
        $newCode = array_key_exists($keyColumn, $data) ? (string) $data[$keyColumn] : $oldCode;

        if ($newCode === $oldCode) {
            unset($data[$keyColumn]);

            return DB::transaction(function () use ($modelClass, $oldCode, $data): Model {
                $record = $modelClass::query()->lockForUpdate()->findOrFail($oldCode);
                if ($data !== []) {
                    $record->update($data);
                }

                return $record->fresh();
            }, 3);
        }

        try {
            return DB::transaction(function () use ($modelClass, $table, $keyColumn, $oldCode, $newCode, $data, $fkChecks, $hasChildren): Model {
                $record = $modelClass::query()->lockForUpdate()->findOrFail($oldCode);

                $exists = DB::table($table)
                    ->where($keyColumn, $newCode)
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        $keyColumn => 'Kode tersebut sudah digunakan.',
                    ]);
                }

                if ($hasChildren($record) && ! self::supportsCascadeUpdate($fkChecks)) {
                    abort(
                        409,
                        'Perubahan kode yang sudah memiliki relasi memerlukan pembaruan skema database (migrasi ON UPDATE CASCADE) terlebih dahulu.'
                    );
                }

                $before = self::snapshotAttributes($record);

                $updatePayload = $data;
                $updatePayload[$keyColumn] = $newCode;
                foreach ($updatePayload as $col => $val) {
                    if (is_array($val)) {
                        $updatePayload[$col] = json_encode(array_values($val), JSON_UNESCAPED_UNICODE);
                    }
                }
                if ($record->usesTimestamps()) {
                    $updatePayload[$record->getUpdatedAtColumn()] = now();
                }

                DB::table($table)
                    ->where($keyColumn, $oldCode)
                    ->update($updatePayload);

                $fresh = $modelClass::query()->findOrFail($newCode);
                $after = self::snapshotAttributes($fresh);

                $changedFields = [];
                foreach (array_keys($after) as $field) {
                    if (in_array($field, ['created_at', 'updated_at'], true)) {
                        continue;
                    }
                    if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                        $changedFields[] = $field;
                    }
                }
                if (! in_array($keyColumn, $changedFields, true)) {
                    $changedFields[] = $keyColumn;
                }

                if (auth()->check()) {
                    Audit::record(
                        'UPDATE',
                        class_basename($modelClass),
                        $newCode,
                        $before,
                        $after + ['changed_fields' => $changedFields],
                    );
                }

                return $fresh;
            }, 3);
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? '');
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $msg = strtolower($e->getMessage());

            if ($driverCode === 1062 || str_contains($msg, 'unique constraint') || str_contains($msg, 'duplicate entry')) {
                throw ValidationException::withMessages([
                    $keyColumn => 'Kode tersebut sudah digunakan oleh perubahan bersamaan.',
                ]);
            }

            if ($sqlState === '23000' || $driverCode === 1451 || $driverCode === 1452 || str_contains($msg, 'foreign key')) {
                abort(
                    409,
                    'Perubahan kode ditolak karena kendala relasi database. Pastikan migrasi ON UPDATE CASCADE sudah diterapkan.'
                );
            }

            throw $e;
        }
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $fkChecks
     */
    public static function supportsCascadeUpdate(array $fkChecks): bool
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = DB::getDatabaseName();
            foreach ($fkChecks as [$childTable, $childCol, $parentTable]) {
                $rule = DB::table('information_schema.KEY_COLUMN_USAGE as kcu')
                    ->join('information_schema.REFERENTIAL_CONSTRAINTS as rc', function ($join) {
                        $join->on('rc.CONSTRAINT_SCHEMA', '=', 'kcu.CONSTRAINT_SCHEMA')
                            ->on('rc.CONSTRAINT_NAME', '=', 'kcu.CONSTRAINT_NAME')
                            ->on('rc.TABLE_NAME', '=', 'kcu.TABLE_NAME');
                    })
                    ->where('kcu.TABLE_SCHEMA', $database)
                    ->where('kcu.TABLE_NAME', $childTable)
                    ->where('kcu.COLUMN_NAME', $childCol)
                    ->where('kcu.REFERENCED_TABLE_NAME', $parentTable)
                    ->value('rc.UPDATE_RULE');

                if (strtoupper((string) $rule) !== 'CASCADE') {
                    return false;
                }
            }

            return true;
        }

        if ($driver === 'sqlite') {
            foreach ($fkChecks as [$childTable, $childCol, $parentTable]) {
                $fks = DB::select('PRAGMA foreign_key_list("'.$childTable.'")');
                $matched = false;
                foreach ($fks as $fk) {
                    if ($fk->table === $parentTable && $fk->from === $childCol && strtoupper((string) $fk->on_update) === 'CASCADE') {
                        $matched = true;
                        break;
                    }
                }
                if (! $matched) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    private static function snapshotAttributes(Model $model): array
    {
        $attrs = $model->getAttributes();
        foreach ($model->getCasts() as $key => $cast) {
            if (array_key_exists($key, $attrs) && in_array($cast, ['array', 'json', 'object'], true)) {
                $attrs[$key] = $model->getAttribute($key);
            }
        }

        return $attrs;
    }
}
