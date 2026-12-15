<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('struktur', function (Blueprint $table) {
            $table->increments('id_struktur');
            $table->string('nama', 255);
            $table->string('jabatan', 100);
            $table->string('foto', 255)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('struktur');
    }
};
