<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('id_user', 10);
            $table->string('item_type', 20)->default('catalog'); 
            $table->string('id_product', 10)->nullable();
            $table->string('name', 150);
            $table->integer('price');
            $table->string('img', 255)->nullable();
            $table->integer('qty')->default(1);
            $table->text('notes')->nullable(); // detail pilihan untuk custom
            $table->timestamps();

            $table->foreign('id_user')->references('id_user')->on('users')->onDelete('cascade');
            $table->foreign('id_product')->references('id_product')->on('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};