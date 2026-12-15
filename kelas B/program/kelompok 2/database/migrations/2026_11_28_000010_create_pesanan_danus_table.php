<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_danus', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_pesanan');
            $table->unsignedInteger('id_event');
            $table->string('kode_pesanan', 40);
            $table->string('nama_pembeli', 120);
            $table->string('no_whatsapp', 20);
            $table->decimal('total', 14, 2);
            $table->enum('metode_pembayaran', ['TUNAI', 'QRIS']);
            $table->enum('metode_penerimaan', ['AMBIL', 'ANTAR'])->default('AMBIL');
            $table->string('jam_penerimaan', 5)->nullable();
            $table->string('lokasi_pengantaran', 255)->nullable();
            $table->enum('status_pembayaran', ['MENUNGGU', 'LUNAS', 'DITOLAK'])->default('MENUNGGU');
            $table->enum('status_pesanan', ['DIBUAT', 'SIAP_DIAMBIL', 'DIAMBIL', 'DIBATALKAN', 'TIDAK_DIAMBIL'])->default('DIBUAT');
            $table->string('bukti_pembayaran', 255)->nullable();
            $table->timestamp('batas_waktu_bayar')->nullable();
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            $table->dateTime('waktu_verifikasi')->nullable();
            $table->dateTime('diambil_pada')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique('kode_pesanan', 'kode_pesanan');
            $table->index('diverifikasi_oleh', 'diverifikasi_oleh');
            $table->index(['id_event', 'status_pembayaran', 'created_at'], 'idx_pesanan_laporan');

            $table->foreign('id_event', 'pesanan_danus_ibfk_1')->references('id_event')->on('pengaturan_danus');
            $table->foreign('diverifikasi_oleh', 'pesanan_danus_ibfk_2')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_danus');
    }
};
