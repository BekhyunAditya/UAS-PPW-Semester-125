<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kas', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_kas');
            $table->unsignedInteger('id_pesanan')->nullable();
            $table->unsignedBigInteger('dicatat_oleh');
            $table->date('tanggal');
            $table->enum('jenis', ['MASUK', 'KELUAR']);
            $table->string('keterangan', 255)->nullable();
            $table->decimal('jumlah', 14, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unsignedInteger('id_kategori');

            $table->unique('id_pesanan', 'id_pesanan');
            $table->index('dicatat_oleh', 'dicatat_oleh');
            $table->index('tanggal', 'idx_kas_tanggal');

            $table->foreign('id_pesanan', 'kas_ibfk_1')->references('id_pesanan')->on('pesanan_danus');
            $table->foreign('dicatat_oleh', 'kas_ibfk_2')->references('id')->on('users');
            $table->foreign('id_kategori')->references('id_kategori')->on('kategori_kas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kas');
    }
};
