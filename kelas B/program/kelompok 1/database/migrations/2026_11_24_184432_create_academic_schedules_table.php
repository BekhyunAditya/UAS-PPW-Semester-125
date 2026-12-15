<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('academic_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('subject_code');
            $table->string('lecturer_code');
            $table->string('room_code');
            $table->unsignedTinyInteger('day_of_week'); // 1 (Mon) to 7 (Sun)
            $table->time('start_time');
            $table->time('end_time');
            $table->date('effective_from');
            $table->date('effective_to');
            $table->timestamps();

            $table->foreign('subject_code')->references('subject_code')->on('subjects')->cascadeOnDelete();
            $table->foreign('lecturer_code')->references('lecturer_code')->on('lecturers')->cascadeOnDelete();
            $table->foreign('room_code')->references('room_code')->on('rooms')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_schedules');
    }
};
