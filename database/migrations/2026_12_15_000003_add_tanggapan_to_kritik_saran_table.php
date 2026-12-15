<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kritik_saran', function (Blueprint $table) {
            $table->text('tanggapan')->nullable()->after('status');
            $table->unsignedBigInteger('ditanggapi_oleh')->nullable()->after('tanggapan');
            $table->timestamp('ditanggapi_pada')->nullable()->after('ditanggapi_oleh');

            $table->foreign('ditanggapi_oleh')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kritik_saran', function (Blueprint $table) {
            $table->dropForeign(['ditanggapi_oleh']);
            $table->dropColumn(['tanggapan', 'ditanggapi_oleh', 'ditanggapi_pada']);
        });
    }
};
