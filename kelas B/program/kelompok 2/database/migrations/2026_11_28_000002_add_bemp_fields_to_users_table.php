<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('id_divisi')->nullable();
            $table->string('nim', 20);
            $table->string('no_whatsapp', 20)->nullable();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->enum('role', ['STAFF', 'SEKRETARIS', 'BENDAHARA', 'ADMIN'])->default('STAFF');
            $table->enum('status', ['AKTIF', 'NONAKTIF'])->default('AKTIF');
            $table->boolean('must_change_password')->default(true);
            $table->string('jabatan', 100)->nullable();

            $table->unique('nim', 'users_nim_unique');
            $table->index('id_divisi', 'users_id_divisi_foreign');
            $table->foreign('id_divisi', 'users_id_divisi_foreign')->references('id_divisi')->on('divisi');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('users_id_divisi_foreign');
            $table->dropIndex('users_id_divisi_foreign');
            $table->dropUnique('users_nim_unique');

            $table->dropColumn([
                'id_divisi',
                'nim',
                'no_whatsapp',
                'angkatan',
                'role',
                'status',
                'must_change_password',
                'jabatan',
            ]);
        });
    }
};
