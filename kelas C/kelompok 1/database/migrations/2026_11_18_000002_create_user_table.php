<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user', function (Blueprint $table) {
            $table->string('id_user', 5)->primary();
            $table->text('nama_user');
            $table->string('username', 20);
            $table->string('email', 50);
            $table->string('password', 255);
            $table->string('telp', 15);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user');
    }
};
