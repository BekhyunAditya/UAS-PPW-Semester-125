
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('cost_price')->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
        });

        Schema::table('custom_options', function (Blueprint $table) {
            $table->unsignedInteger('cost_price')->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['cost_price', 'discount_percent']);
        });

        Schema::table('custom_options', function (Blueprint $table) {
            $table->dropColumn(['cost_price', 'discount_percent']);
        });
    }
};
