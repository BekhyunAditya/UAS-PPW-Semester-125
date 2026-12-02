<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title');
            $table->string('course_name', 100);
            $table->dateTime('deadline');

            $table->unsignedInteger('estimated_minutes');
            $table->unsignedInteger('remaining_minutes');

            $table->enum('work_type', ['Sprint', 'Flexible'])
                ->default('Flexible');

            $table->enum('priority', ['Tinggi', 'Sedang', 'Rendah'])
                ->default('Rendah');

            $table->text('notes')->nullable();

            $table->enum('status', [
                'Belum Terjadwal',
                'Terjadwal',
                'Berisiko',
                'Selesai',
                'Terlewat'
            ])->default('Belum Terjadwal');

            $table->timestamps();

            $table->index(
                ['user_id', 'status', 'deadline'],
                'idx_tasks_user_status_deadline'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
