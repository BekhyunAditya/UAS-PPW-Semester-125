<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel orders untuk mencatat pesanan preorder dan antrean harian.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('kode_antrean', 10); // Format #A001, #A002, reset per hari
            $table->string('pickup_time', 100);
            $table->text('catatan')->nullable();
            $table->unsignedInteger('total_harga'); // Dihitung ulang di server dari tabel menus
            $table->enum('status', [
                'diterima',
                'disiapkan',
                'siap_diambil',
                'selesai',
                'dibatalkan',
            ])->default('diterima');
            $table->date('tanggal_pesan');
            $table->timestamps();

            // Menjamin kode antrean unik pada setiap tanggal transaksi
            $table->unique(['kode_antrean', 'tanggal_pesan'], 'orders_kode_tanggal_unique');

            // Mempercepat query dashboard antrean harian dapur
            $table->index(['tanggal_pesan', 'status']);
        });
    }

    /**
     * Rollback tabel orders.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
