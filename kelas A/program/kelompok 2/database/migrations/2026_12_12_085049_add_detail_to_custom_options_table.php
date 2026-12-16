<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_options', function (Blueprint $table) {
            $table->string('flower_category', 50)->nullable()->after('option_category');
            $table->text('description')->nullable()->after('custom_name');
        });
    }
    public function down(): void
    {
        Schema::table('custom_options', function (Blueprint $table) {
            $table->dropColumn(['flower_category', 'description']);
        });
    }
};
