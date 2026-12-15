<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_danus', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_menu');
            $table->unsignedInteger('id_event');
            $table->string('nama_produk', 120);
            $table->enum('kategori', ['MAKANAN', 'MINUMAN', 'MERCHANDISE'])->default('MAKANAN');
            $table->text('deskripsi')->nullable();
            $table->decimal('harga', 14, 2);
            $table->unsignedInteger('stok')->default(0);
            $table->string('satuan', 20)->nullable()->default('porsi');
            $table->string('foto', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['id_event', 'nama_produk'], 'uq_menu_event');

            $table->foreign('id_event', 'menu_danus_ibfk_1')->references('id_event')->on('pengaturan_danus');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_danus');
    }
};
