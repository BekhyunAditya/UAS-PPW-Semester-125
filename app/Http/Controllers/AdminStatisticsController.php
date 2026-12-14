<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminStatisticsController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        $start30 = $today->copy()->subDays(29);
        $start7 = $today->copy()->subDays(6);

        // Pesanan yang sudah dibayar dalam 30 hari terakhir.
        $paidOrders = DB::table('orders')
            ->where('payment_status', 'paid')
            ->whereBetween('order_date', [
                $start30->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->get();

        // Data grafik 7 hari terakhir.
        $orders7 = $paidOrders->filter(function ($order) use ($start7, $today) {
            $date = Carbon::parse($order->order_date);

            return $date->between(
                $start7->copy()->startOfDay(),
                $today->copy()->endOfDay()
            );
        });

        $labels7 = [];
        $values7 = [];

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        for ($i = 0; $i < 7; $i++) {
            $date = $start7->copy()->addDays($i);

            $labels7[] = $dayNames[$date->dayOfWeek];

            $values7[] = (int) $orders7
                ->filter(fn ($order) =>
                    Carbon::parse($order->order_date)->toDateString()
                    === $date->toDateString()
                )
                ->sum('total_price');
        }

        // Data grafik 30 hari terakhir.
        $labels30 = [];
        $values30 = [];

        for ($i = 0; $i < 5; $i++) {
            $periodStart = $start30->copy()->addDays($i * 7);
            $periodEnd = $periodStart->copy()->addDays(6);

            if ($periodEnd->greaterThan($today)) {
                $periodEnd = $today->copy();
            }

            $labels30[] = 'Minggu ' . ($i + 1);

            $values30[] = (int) $paidOrders
                ->filter(fn ($order) =>
                    Carbon::parse($order->order_date)->between(
                        $periodStart->copy()->startOfDay(),
                        $periodEnd->copy()->endOfDay()
                    )
                )
                ->sum('total_price');
        }

        // Perhitungan KPI.
        $buildKpi = function ($orders) {
            $revenue = (int) $orders->sum('total_price');
            $count = $orders->count();

            return [
                'revenue' => $revenue,
                'orders' => $count,
                'avg' => $count > 0
                    ? (int) round($revenue / $count)
                    : 0,
            ];
        };

        $kpi7 = $buildKpi($orders7);
        $kpi30 = $buildKpi($paidOrders);

        // Pelanggan baru.
        $customers7 = DB::table('users')
            ->where('role', 'customer')
            ->whereBetween('created_at', [
                $start7->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->count();

        $customers30 = DB::table('users')
            ->where('role', 'customer')
            ->whereBetween('created_at', [
                $start30->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->count();

        // Data penjualan kategori produk katalog.
        $productCategories = DB::table('order_details')
            ->join('orders', 'order_details.id_order', '=', 'orders.id_order')
            ->join('products', 'order_details.id_product', '=', 'products.id_product')
            ->where('orders.payment_status', 'paid')
            ->whereBetween('orders.order_date', [
                $start30->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->selectRaw("
                COALESCE(NULLIF(products.category, ''), 'Lainnya') as name,
                SUM(order_details.item_qty) as sold
            ")
            ->groupBy('products.category');

        // Data penjualan kategori produk custom.
        $customCategories = DB::table('order_details')
            ->join('orders', 'order_details.id_order', '=', 'orders.id_order')
            ->join('custom_options', 'order_details.id_custom', '=', 'custom_options.id_custom')
            ->where('orders.payment_status', 'paid')
            ->whereBetween('orders.order_date', [
                $start30->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->selectRaw("
                COALESCE(NULLIF(custom_options.option_category, ''), 'Lainnya') as name,
                SUM(order_details.item_qty) as sold
            ")
            ->groupBy('custom_options.option_category');

        // Gabungkan kategori katalog dan custom.
        $categorySales = DB::query()
            ->fromSub(
                $productCategories->unionAll($customCategories),
                'category_data'
            )
            ->select('name')
            ->selectRaw('SUM(sold) as sold')
            ->groupBy('name')
            ->orderByDesc('sold')
            ->get();

        $totalCategorySold = $categorySales->sum('sold');

        $categorySales = $categorySales->map(function ($category) use ($totalCategorySold) {
            return [
                'name' => ucfirst($category->name),
                'percent' => $totalCategorySold > 0
                    ? (int) round(($category->sold / $totalCategorySold) * 100)
                    : 0,
            ];
        });

        // Produk terlaris dari katalog.
        $productBestSellers = DB::table('order_details')
            ->join('orders', 'order_details.id_order', '=', 'orders.id_order')
            ->join('products', 'order_details.id_product', '=', 'products.id_product')
            ->where('orders.payment_status', 'paid')
            ->whereBetween('orders.order_date', [
                $start30->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->selectRaw("
                CONCAT('product-', products.id_product) as item_id,
                products.name_product as name,
                SUM(order_details.item_qty) as sold,
                SUM(order_details.item_qty * order_details.item_price) as revenue
            ")
            ->groupBy('products.id_product', 'products.name_product');

        // Produk terlaris dari custom.
        $customBestSellers = DB::table('order_details')
            ->join('orders', 'order_details.id_order', '=', 'orders.id_order')
            ->join('custom_options', 'order_details.id_custom', '=', 'custom_options.id_custom')
            ->where('orders.payment_status', 'paid')
            ->whereBetween('orders.order_date', [
                $start30->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->selectRaw("
                CONCAT('custom-', custom_options.id_custom) as item_id,
                custom_options.custom_name as name,
                SUM(order_details.item_qty) as sold,
                SUM(order_details.item_qty * order_details.item_price) as revenue
            ")
            ->groupBy('custom_options.id_custom', 'custom_options.custom_name');

        // Gabungkan dan ambil 5 produk terlaris.
        $bestSellers = DB::query()
            ->fromSub(
                $productBestSellers->unionAll($customBestSellers),
                'best_seller_data'
            )
            ->select('item_id', 'name')
            ->selectRaw('SUM(sold) as sold')
            ->selectRaw('SUM(revenue) as revenue')
            ->groupBy('item_id', 'name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        return view('admin-statistics', compact(
            'kpi7',
            'kpi30',
            'customers7',
            'customers30',
            'labels7',
            'values7',
            'labels30',
            'values30',
            'categorySales',
            'bestSellers'
        ));
    }
}
