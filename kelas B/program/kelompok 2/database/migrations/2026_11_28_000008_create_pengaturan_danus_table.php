<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_danus', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_event');
            $table->unsignedBigInteger('dibuat_oleh');
            $table->string('nama_event', 150);
            $table->dateTime('pemesanan_mulai');
            $table->dateTime('pemesanan_tutup');
            $table->dateTime('pengambilan_mulai');
            $table->dateTime('pengambilan_selesai');
            $table->string('lokasi_pengambilan', 200);
            $table->string('gambar_qris', 255)->nullable();
            $table->enum('status', ['DRAFT', 'DIBUKA', 'DITUTUP'])->default('DRAFT');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('dibuat_oleh', 'dibuat_oleh');

            $table->foreign('dibuat_oleh', 'pengaturan_danus_ibfk_1')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_danus');
    }
};
