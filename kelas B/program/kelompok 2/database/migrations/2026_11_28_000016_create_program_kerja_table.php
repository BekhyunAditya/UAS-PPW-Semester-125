<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_program_kerja');
            $table->unsignedBigInteger('dibuat_oleh');
            $table->string('judul', 180);
            $table->string('ringkasan', 255)->nullable();
            $table->text('deskripsi');
            $table->string('gambar', 255)->nullable();
            $table->enum('kategori', ['AKADEMIK', 'SOSIAL', 'KREATIF']);
            $table->enum('status', ['DRAFT', 'AKTIF', 'ARSIP'])->default('DRAFT');
            $table->date('tanggal_pelaksanaan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['status', 'kategori'], 'idx_program_kerja_status_kategori');
            $table->foreign('dibuat_oleh')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_kerja');
    }
};
