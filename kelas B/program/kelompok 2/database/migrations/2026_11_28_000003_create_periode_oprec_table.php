<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_oprec', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->increments('id_periode');
            $table->string('nama_periode', 120);
            $table->dateTime('tanggal_buka');
            $table->dateTime('tanggal_tutup');
            $table->enum('status', ['DRAFT', 'DIBUKA', 'DITUTUP'])->default('DRAFT');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->text('persyaratan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_oprec');
    }
};
