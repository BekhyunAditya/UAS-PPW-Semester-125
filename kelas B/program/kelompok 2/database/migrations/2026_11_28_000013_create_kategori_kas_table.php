<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_kas', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_kategori');
            $table->string('nama_kategori', 80)->unique();
            $table->enum('jenis', ['MASUK', 'KELUAR'])->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_kas');
    }
};
