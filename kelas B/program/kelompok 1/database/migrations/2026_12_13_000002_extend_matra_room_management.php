<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_schedules', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
        });
        // Slot mandiri bukan jadwal akademik. Riwayat permintaan tetap memakai occurrence_id.
        Schema::table('schedule_occurrences', function (Blueprint $table) {
            $table->unsignedBigInteger('academic_schedule_id')->nullable()->change();
            $table->index(['room_code', 'occurrence_date', 'start_time', 'end_time'], 'occ_room_date_time');
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor_name');
            $table->string('action')->index();
            $table->string('object_type');
            $table->string('object_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        // Jangan menghapus riwayat peminjaman mandiri untuk memaksakan rollback.
        if (DB::table('schedule_occurrences')->whereNull('academic_schedule_id')->exists()
            || DB::table('academic_schedules')->whereNotNull('cancelled_at')->exists()) {
            throw new RuntimeException('Rollback memerlukan backup sebelum migrasi karena sudah ada data fitur baru.');
        }
        Schema::dropIfExists('audit_logs');
        Schema::table('schedule_occurrences', function (Blueprint $table) {
            $table->dropIndex('occ_room_date_time');
            $table->unsignedBigInteger('academic_schedule_id')->nullable(false)->change();
        });
        Schema::table('academic_schedules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_at', 'cancellation_reason']);
        });
    }
};
