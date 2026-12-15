<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Frontend menampilkan "Gedung X · Lantai N" pada kartu ruang,
     * jadi kolom ini ditambahkan (nullable agar data lama tetap valid).
     */
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->string('building')->nullable()->after('type');
            $table->unsignedSmallInteger('floor')->nullable()->after('building');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['building', 'floor']);
        });
    }
};
