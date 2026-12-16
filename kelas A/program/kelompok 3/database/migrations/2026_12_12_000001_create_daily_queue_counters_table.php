<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_queue_counters', function (Blueprint $table) {
            $table->date('tanggal')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        // Backfill menjaga urutan antrean ketika aplikasi diperbarui dengan data lama.
        $dates = DB::table('orders')
            ->select('tanggal_pesan')
            ->distinct()
            ->pluck('tanggal_pesan');

        foreach ($dates as $date) {
            $maxNumber = DB::table('orders')
                ->whereDate('tanggal_pesan', $date)
                ->get(['kode_antrean'])
                ->map(function ($order) {
                    return preg_match('/^#A(\\d+)$/', $order->kode_antrean, $matches)
                        ? (int) $matches[1]
                        : 0;
                })
                ->max() ?? 0;

            DB::table('daily_queue_counters')->insert([
                'tanggal' => $date,
                'last_number' => $maxNumber,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_queue_counters');
    }
};
