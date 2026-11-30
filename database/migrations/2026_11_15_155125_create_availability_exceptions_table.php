<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availability_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            
            $table->date('exception_date');
            $table->boolean('is_available')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->string('reason')->nullable();

            $table->timestamps();

            $table->index(
                ['user_id', 'exception_date'],
                'idx_availability_exceptions_user_date'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availability_exceptions');
    }
};
