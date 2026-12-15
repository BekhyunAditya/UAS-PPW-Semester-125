<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_general_ci');

            $table->increments('id_absensi');
            $table->unsignedInteger('id_rapat');
            $table->unsignedBigInteger('id_user');
            $table->enum('status', ['HADIR', 'IZIN', 'ALPA']);
            $table->dateTime('waktu_absen')->nullable();
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['id_rapat', 'id_user'], 'uq_absensi_anggota');
            $table->index('id_user', 'id_user');
            $table->index('dicatat_oleh', 'dicatat_oleh');

            $table->foreign('id_rapat', 'absensi_ibfk_1')->references('id_rapat')->on('rapat');
            $table->foreign('id_user', 'absensi_ibfk_2')->references('id')->on('users');
            $table->foreign('dicatat_oleh', 'absensi_ibfk_3')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
