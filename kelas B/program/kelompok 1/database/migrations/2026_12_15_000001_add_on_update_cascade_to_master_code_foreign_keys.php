<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pj', function (Blueprint $table) {
            $table->dropForeign(['subject_code']);
            $table->foreign('subject_code')
                ->references('subject_code')->on('subjects')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::table('academic_schedules', function (Blueprint $table) {
            $table->dropForeign(['subject_code']);
            $table->dropForeign(['lecturer_code']);
            $table->dropForeign(['room_code']);

            $table->foreign('subject_code')
                ->references('subject_code')->on('subjects')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('lecturer_code')
                ->references('lecturer_code')->on('lecturers')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('room_code')
                ->references('room_code')->on('rooms')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::table('schedule_occurrences', function (Blueprint $table) {
            $table->dropForeign(['room_code']);
            $table->foreign('room_code')
                ->references('room_code')->on('rooms')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropForeign(['subject_code']);
            $table->foreign('subject_code')
                ->references('subject_code')->on('subjects')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropForeign(['subject_code']);
            $table->foreign('subject_code')
                ->references('subject_code')->on('subjects')
                ->cascadeOnDelete();
        });

        Schema::table('schedule_occurrences', function (Blueprint $table) {
            $table->dropForeign(['room_code']);
            $table->foreign('room_code')
                ->references('room_code')->on('rooms')
                ->cascadeOnDelete();
        });

        Schema::table('academic_schedules', function (Blueprint $table) {
            $table->dropForeign(['subject_code']);
            $table->dropForeign(['lecturer_code']);
            $table->dropForeign(['room_code']);

            $table->foreign('subject_code')
                ->references('subject_code')->on('subjects')
                ->cascadeOnDelete();
            $table->foreign('lecturer_code')
                ->references('lecturer_code')->on('lecturers')
                ->cascadeOnDelete();
            $table->foreign('room_code')
                ->references('room_code')->on('rooms')
                ->cascadeOnDelete();
        });

        Schema::table('pj', function (Blueprint $table) {
            $table->dropForeign(['subject_code']);
            $table->foreign('subject_code')
                ->references('subject_code')->on('subjects')
                ->cascadeOnDelete();
        });
    }
};
