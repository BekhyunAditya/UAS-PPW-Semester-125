<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->string('id_order', 10)->primary();
            $table->string('id_user', 10);
            $table->string('order_type', 50);
            $table->string('fulfillment_method', 50);
            $table->text('delivery_address')->nullable();
            $table->string('status', 30)->default('diterima');
            $table->string('payment_status', 30)->default('unpaid');
            $table->integer('total_price');
            $table->dateTime('order_date');
            $table->timestamps();

            $table->foreign('id_user')
                  ->references('id_user')
                  ->on('users')
                  ->onDetele('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
