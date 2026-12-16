<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_details', function (Blueprint $table) {
            $table->string('id_detail', 10)->primary();
            $table->string('id_order', 10);
            $table->string('id_product', 10)->nullable();
            $table->string('id_custom', 10)->nullable();
            $table->integer('item_qty');
            $table->integer('item_price');
            $table->text('custom_notes')->nullable();
            $table->string('greeting_template', 100)->nullable();
            $table->text('greeting_message')->nullable();
            $table->timestamps();

            $table->foreign('id_order')
                  ->references('id_order')
                  ->on('orders')
                  ->onDelete('cascade');

            $table->foreign('id_product')
                  ->references('id_product')
                  ->on('products')
                  ->nullOnDelete();

            $table->foreign('id_custom')
                  ->references('id_custom')
                  ->on('custom_options')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};
