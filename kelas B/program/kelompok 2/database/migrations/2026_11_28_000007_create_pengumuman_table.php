<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_general_ci');

            $table->increments('id_pengumuman');
            $table->unsignedBigInteger('dibuat_oleh');
            $table->string('judul', 180);
            $table->text('isi');
            $table->string('kategori', 60);
            $table->enum('status', ['DRAFT', 'AKTIF', 'ARSIP'])->default('DRAFT');
            $table->enum('visibilitas', ['PUBLIK', 'INTERNAL'])->default('INTERNAL');
            $table->string('gambar', 255)->nullable();
            $table->dateTime('tanggal_publikasi')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('dibuat_oleh', 'dibuat_oleh');

            $table->foreign('dibuat_oleh', 'pengumuman_ibfk_1')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
