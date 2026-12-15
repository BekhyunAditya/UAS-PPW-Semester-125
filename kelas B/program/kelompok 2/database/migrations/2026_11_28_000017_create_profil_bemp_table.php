<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_bemp', function (Blueprint $table) {
            $table->engine('InnoDB');

            $table->unsignedTinyInteger('id_profil')->default(1)->primary();
            $table->string('nama_organisasi', 150);
            $table->text('deskripsi');
            $table->text('visi')->nullable();
            $table->text('misi')->nullable();
            $table->string('gambar', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->string('email', 191)->nullable();
            $table->string('alamat', 255)->nullable();
            $table->string('instagram', 255)->nullable();
            $table->string('tiktok', 255)->nullable();
            $table->string('youtube', 255)->nullable();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE profil_bemp ADD CONSTRAINT chk_profil_bemp_tunggal CHECK (id_profil = 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_bemp');
    }
};
