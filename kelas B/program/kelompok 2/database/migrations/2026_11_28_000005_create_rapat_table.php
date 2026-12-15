<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapat', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_rapat');
            $table->unsignedInteger('id_divisi')->nullable();
            $table->unsignedBigInteger('dibuat_oleh');
            $table->string('agenda', 160);
            $table->text('deskripsi')->nullable();
            $table->string('lokasi', 160);
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->enum('status', ['TERJADWAL', 'BERLANGSUNG', 'SELESAI', 'DIBATALKAN'])->default('TERJADWAL');
            $table->string('kode_absensi_hash', 255)->nullable();
            $table->dateTime('absensi_dibuka_pada')->nullable();
            $table->dateTime('absensi_ditutup_pada')->nullable();
            $table->boolean('sesi_absensi_aktif')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('id_divisi', 'id_divisi');
            $table->index('dibuat_oleh', 'dibuat_oleh');
            $table->index('mulai', 'idx_rapat_mulai');

            $table->foreign('id_divisi', 'rapat_ibfk_1')->references('id_divisi')->on('divisi');
            $table->foreign('dibuat_oleh', 'rapat_ibfk_2')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapat');
    }
};
