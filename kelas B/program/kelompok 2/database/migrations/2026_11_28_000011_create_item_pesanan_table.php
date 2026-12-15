<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_pesanan', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_item');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_menu');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 14, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['id_pesanan', 'id_menu'], 'uq_item_menu');
            $table->index('id_menu', 'id_menu');

            $table->foreign('id_pesanan', 'item_pesanan_ibfk_1')->references('id_pesanan')->on('pesanan_danus');
            $table->foreign('id_menu', 'item_pesanan_ibfk_2')->references('id_menu')->on('menu_danus');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pesanan');
    }
};
