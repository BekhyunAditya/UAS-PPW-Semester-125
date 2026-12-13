<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
        });

        Schema::table('custom_options', function (Blueprint $table) {
            if (Schema::hasColumn('custom_options', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedTinyInteger('discount_percent')->default(0)->after('cost_price');
        });

        Schema::table('custom_options', function (Blueprint $table) {
            $table->unsignedTinyInteger('discount_percent')->default(0)->after('cost_price');
        });
    }
};