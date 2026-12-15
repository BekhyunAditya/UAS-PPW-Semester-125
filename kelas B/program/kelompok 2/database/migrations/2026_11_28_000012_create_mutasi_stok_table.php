<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_mutasi');
            $table->unsignedInteger('id_menu');
            $table->unsignedInteger('id_pesanan')->nullable();
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->enum('jenis', ['MASUK', 'KELUAR']);
            $table->enum('aktivitas', ['STOK_AWAL', 'RESTOCK', 'PESANAN', 'PEMBATALAN', 'KOREKSI']);
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('stok_sebelum');
            $table->unsignedInteger('stok_sesudah');
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('id_pesanan', 'id_pesanan');
            $table->index('dicatat_oleh', 'dicatat_oleh');
            $table->index(['id_menu', 'id_mutasi'], 'idx_mutasi_menu');

            $table->foreign('id_menu', 'mutasi_stok_ibfk_1')->references('id_menu')->on('menu_danus');
            $table->foreign('id_pesanan', 'mutasi_stok_ibfk_2')->references('id_pesanan')->on('pesanan_danus');
            $table->foreign('dicatat_oleh', 'mutasi_stok_ibfk_3')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
