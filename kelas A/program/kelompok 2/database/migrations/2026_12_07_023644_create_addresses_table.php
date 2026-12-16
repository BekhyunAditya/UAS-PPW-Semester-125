<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->string('id_user', 10);
            $table->string('label', 100);
            $table->string('recipient', 100)->nullable();
            $table->string('phone', 20);
            $table->text('address');
            $table->integer('shipping')->default(15000);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->foreign('id_user')->references('id_user')->on('users')->onDelete('cascade');
        });
    }
    public function down(): void { Schema::dropIfExists('addresses'); }
};