<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('focus_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('task_id')
                ->constrained('tasks')
                ->cascadeOnDelete();
            $table->foreignId('schedule_block_id')
                ->constrained('schedule_blocks')
                ->cascadeOnDelete();

            $table->datetime('started_at');
            $table->datetime('ended_at')->nullable();

            $table->enum('method',['Micro','Klasik','Akademik','JamEfektif','DeskTime','DeepWork'])->default('Klasik');
            $table->enum('session_status',['Selesai','SedangBerlangsung', 'Batal'])->default('Selesai');
            $table->timestamps();

            $table->index(
                ['user_id', 'task_id', 'schedule_block_id', 'started_at', 'ended_at'],
                'idx_focus_sessions_user_task_schedule_start_end'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('focus_sessions');
    }
};
