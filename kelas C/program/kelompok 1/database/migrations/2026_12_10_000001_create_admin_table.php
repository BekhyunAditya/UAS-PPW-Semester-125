<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin', function (Blueprint $table) {
            $table->string('id_admin', 5)->primary();
            $table->string('nama_admin', 100);
            $table->string('username', 20)->unique();
            $table->string('email', 50)->unique();
            $table->string('password', 255);
            $table->string('telp', 15)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin');
    }
};
