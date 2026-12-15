<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kritik_saran', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_kritik_saran');
            $table->string('nama', 120)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('subjek', 150)->nullable();
            $table->enum('kategori', ['KRITIK', 'SARAN', 'MASUKAN', 'LAINNYA'])->default('SARAN');
            $table->text('pesan');
            $table->enum('status', ['BARU', 'DIBACA', 'SELESAI'])->default('BARU');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kritik_saran');
    }
};
