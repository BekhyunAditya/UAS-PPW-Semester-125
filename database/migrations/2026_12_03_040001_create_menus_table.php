<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel menus untuk menyimpan katalog makanan, minuman, dan snack kantin.
     */
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('nama_menu', 120);
            $table->enum('kategori', ['Makanan', 'Minuman', 'Snack']);
            $table->text('deskripsi');
            $table->unsignedInteger('harga'); // Disimpan dalam satuan Rupiah (integer)
            $table->decimal('rating', 2, 1)->default(4.8);
            $table->string('gambar')->nullable();
            $table->boolean('is_tersedia')->default(true);
            $table->timestamps();

            // Mempercepat query filter tab kategori & status ketersediaan menu
            $table->index(['kategori', 'is_tersedia']);
        });
    }

    /**
     * Rollback tabel menus.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
