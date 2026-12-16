<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_options', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(10);
            $table->string('unit', 30)->default('pcs');
        });
    }

    public function down(): void
    {
        Schema::table('custom_options', function (Blueprint $table) {
            $table->dropColumn([
                'stock',
                'min_stock',
                'unit',
            ]);
        });
    }
};