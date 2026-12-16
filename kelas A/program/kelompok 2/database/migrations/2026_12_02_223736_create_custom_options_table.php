<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_options', function (Blueprint $table) {
            $table->string('id_custom', 10)->primary();
            $table->string('option_category', 50);
            $table->string('custom_name', 100);
            $table->integer('custom_price');
            $table->string('img_option', 255)->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_options');
    }
};
