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
        Schema::create('schedule_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_schedule_id')->constrained('academic_schedules')->cascadeOnDelete();
            $table->string('room_code');
            $table->date('occurrence_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status')->default('PENDING_CONFIRMATION');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('confirmation_deadline');
            $table->timestamps();

            $table->foreign('room_code')->references('room_code')->on('rooms')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_occurrences');
    }
};
