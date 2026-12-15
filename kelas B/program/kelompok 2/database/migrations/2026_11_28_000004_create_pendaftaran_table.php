<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_general_ci');

            $table->increments('id_pendaftaran');
            $table->unsignedInteger('id_periode');
            $table->unsignedInteger('id_divisi_1');
            $table->unsignedInteger('id_divisi_2')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->string('nama', 120);
            $table->string('nim', 20);
            $table->string('email', 191);
            $table->string('no_whatsapp', 20);
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->text('alasan');
            $table->string('tautan_berkas', 500)->nullable();
            $table->string('berkas_krs', 255)->nullable();
            $table->string('berkas_cv', 255)->nullable();
            $table->enum('status', ['MENDAFTAR', 'SELEKSI_BERKAS', 'WAWANCARA', 'LOLOS', 'DITOLAK'])->default('MENDAFTAR');
            $table->text('catatan_seleksi')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unsignedInteger('id_divisi_diterima')->nullable();

            $table->unique(['id_periode', 'nim'], 'uq_oprec_nim');
            $table->unique('id_user', 'id_user');
            $table->index('id_divisi_1', 'id_divisi_1');
            $table->index('id_divisi_2', 'id_divisi_2');

            $table->foreign('id_periode', 'pendaftaran_ibfk_1')->references('id_periode')->on('periode_oprec');
            $table->foreign('id_divisi_1', 'pendaftaran_ibfk_2')->references('id_divisi')->on('divisi');
            $table->foreign('id_divisi_2', 'pendaftaran_ibfk_3')->references('id_divisi')->on('divisi');
            $table->foreign('id_user', 'pendaftaran_ibfk_4')->references('id')->on('users');
            $table->foreign('id_divisi_diterima')->references('id_divisi')->on('divisi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran');
    }
};
