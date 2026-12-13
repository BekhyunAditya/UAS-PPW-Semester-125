<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapangan', function (Blueprint $table) {
            $table->string('id_lapangan', 5)->primary();
            $table->string('id_jenis', 5);
            $table->string('nama_lapangan', 50);
            $table->integer('harga_per_jam');
            $table->string('lokasi', 255);
            $table->string('status', 25);

            $table->foreign('id_jenis')
                ->references('id_jenis')
                ->on('jenis_olahraga')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapangan');
    }
};
