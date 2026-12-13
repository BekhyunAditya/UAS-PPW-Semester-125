<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->string('id_pembayaran', 10)->primary();
            $table->string('id_booking', 5);
            $table->string('gateway', 30)->default('buatqris');
            $table->string('transaction_id', 64)->nullable()->unique();
            $table->string('qris_method', 30)->nullable();
            $table->string('fee_by', 20)->default('user');
            $table->integer('amount');
            $table->integer('total_amount')->nullable();
            $table->integer('credit_amount')->nullable();
            $table->integer('admin_fee')->nullable();
            $table->text('qr_url')->nullable();
            $table->longText('qris_image')->nullable();
            $table->text('payment_url')->nullable();
            $table->string('status', 25)->default('pending');
            $table->boolean('is_test')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();

            $table->foreign('id_booking')
                ->references('id_booking')
                ->on('booking')
                ->cascadeOnDelete();

            $table->index(['id_booking', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
