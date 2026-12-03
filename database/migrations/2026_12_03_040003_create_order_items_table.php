<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel order_items untuk detail item tiap pesanan.
     * harga_satuan menyimpan snapshot harga saat checkout agar riwayat tetap akurat.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('menu_id')
                ->constrained('menus')
                ->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedInteger('harga_satuan');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    /**
     * Rollback tabel order_items.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
