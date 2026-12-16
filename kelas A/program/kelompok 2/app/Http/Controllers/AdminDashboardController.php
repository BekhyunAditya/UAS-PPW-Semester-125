<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Products;
use App\Models\custom_options;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // ======================================
        // 1. KARTU RINGKASAN
        // ======================================

        $totalOrders = DB::table('orders')->count();

        $totalRevenue = DB::table('orders')
            ->where('payment_status', 'paid')
            ->sum('total_price');

        // Ambil stok dari products.
        $products = Products::where(function ($query) {
            $query->whereNull('category')
                ->orWhere('category', '!=', 'wrapper');
        })->get();

        // Ambil stok dari custom_options.
        $customOptions = custom_options::whereIn(
            'option_category',
            ['flower', 'wrapper', 'accessory', 'ribbon']
        )->get();

        // Gabungkan seluruh stok.
        $allInventory = collect();

        foreach ($products as $product) {
            $allInventory->push([
                'name' => $product->name_product,
                'stock' => (int) $product->stock,
                'min_stock' => (int) $product->min_stock,
                'unit' => 'Produk',
            ]);
        }

        foreach ($customOptions as $item) {
            $allInventory->push([
                'name' => $item->custom_name,
                'stock' => (int) $item->stock,
                'min_stock' => (int) $item->min_stock,
                'unit' => $item->unit ?? 'pcs',
            ]);
        }

        $lowStockCount = $allInventory
            ->filter(function ($item) {
                return $item['stock'] <= $item['min_stock'];
            })
            ->count();

        $newOrders = DB::table('orders')
            ->whereIn('status', ['accepted', 'ready'])
            ->count();

        $statsCards = [
            [
                'icon' => 'assignment',
                'label' => 'Total pesanan',
                'value' => number_format($totalOrders, 0, ',', '.'),
                'trend' => null,
                'trend_type' => null,
            ],
            [
                'icon' => 'account_balance_wallet',
                'label' => 'Total pendapatan',
                'value' => 'Rp' . number_format($totalRevenue, 0, ',', '.'),
                'trend' => null,
                'trend_type' => null,
            ],
            [
                'icon' => 'inventory_2',
                'label' => 'Stok menipis',
                'value' => number_format($lowStockCount, 0, ',', '.'),
                'trend' => null,
                'trend_type' => null,
            ],
            [
                'icon' => 'receipt_long',
                'label' => 'Pesanan baru',
                'value' => number_format($newOrders, 0, ',', '.'),
                'trend' => null,
                'trend_type' => null,
            ],
        ];

        // ======================================
        // 2. GRAFIK PENJUALAN 7 HARI
        // ======================================

        $start7 = $today->copy()->subDays(6);

        $sales7 = DB::table('orders')
            ->where('payment_status', 'paid')
            ->whereBetween('order_date', [
                $start7->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->get();

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        $labels7 = [];
        $values7 = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start7->copy()->addDays($i);

            $labels7[] = $dayNames[$date->dayOfWeek];

            $values7[] = (int) $sales7
                ->filter(function ($order) use ($date) {
                    return Carbon::parse($order->order_date)
                        ->toDateString() === $date->toDateString();
                })
                ->sum('total_price');
        }

        // ======================================
        // 3. GRAFIK PENJUALAN 30 HARI
        // ======================================

        $start30 = $today->copy()->subDays(29);

        $sales30 = DB::table('orders')
            ->where('payment_status', 'paid')
            ->whereBetween('order_date', [
                $start30->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->get();

        $labels30 = [];
        $values30 = [];

        for ($i = 0; $i < 4; $i++) {
            $periodStart = $start30->copy()->addDays($i * 7);
            $periodEnd = $periodStart->copy()->addDays(6);

            if ($periodEnd->greaterThan($today)) {
                $periodEnd = $today->copy();
            }

            $labels30[] = 'Minggu ' . ($i + 1);

            $values30[] = (int) $sales30
                ->filter(function ($order) use ($periodStart, $periodEnd) {
                    return Carbon::parse($order->order_date)->between(
                        $periodStart->copy()->startOfDay(),
                        $periodEnd->copy()->endOfDay()
                    );
                })
                ->sum('total_price');
        }

        // ======================================
        // 4. GRAFIK PENJUALAN 90 HARI
        // ======================================

        $start90 = $today->copy()->subMonths(2)->startOfMonth();

        $sales90 = DB::table('orders')
            ->where('payment_status', 'paid')
            ->whereBetween('order_date', [
                $start90->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->get();

        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $labels90 = [];
        $values90 = [];

        for ($i = 0; $i < 3; $i++) {
            $monthStart = $start90->copy()->addMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();

            if ($monthEnd->greaterThan($today)) {
                $monthEnd = $today->copy();
            }

            $labels90[] = $monthNames[$monthStart->month];

            $values90[] = (int) $sales90
                ->filter(function ($order) use ($monthStart, $monthEnd) {
                    return Carbon::parse($order->order_date)->between(
                        $monthStart->copy()->startOfDay(),
                        $monthEnd->copy()->endOfDay()
                    );
                })
                ->sum('total_price');
        }

        $salesOverviewData = [
            '7d' => [
                'labels' => $labels7,
                'values' => $values7,
            ],
            '30d' => [
                'labels' => $labels30,
                'values' => $values30,
            ],
            '90d' => [
                'labels' => $labels90,
                'values' => $values90,
            ],
        ];

        // ======================================
        // 5. PESANAN TERBARU
        // ======================================

        $orders = DB::table('orders')
            ->leftJoin('users', 'orders.id_user', '=', 'users.id_user')
            ->select(
                'orders.id_order',
                'orders.total_price',
                'orders.order_date',
                'orders.status',
                'users.name as customer'
            )
            ->orderByDesc('orders.order_date')
            ->limit(8)
            ->get();

        $orderIds = $orders->pluck('id_order');

        $orderItems = DB::table('order_details')
            ->leftJoin(
                'products',
                'order_details.id_product',
                '=',
                'products.id_product'
            )
            ->leftJoin(
                'custom_options',
                'order_details.id_custom',
                '=',
                'custom_options.id_custom'
            )
            ->whereIn('order_details.id_order', $orderIds)
            ->select(
                'order_details.id_order',
                DB::raw("
                    GROUP_CONCAT(
                        CONCAT(
                            order_details.item_qty,
                            '× ',
                            COALESCE(
                                products.name_product,
                                custom_options.custom_name,
                                'Item'
                            )
                        )
                        SEPARATOR ', '
                    ) as items
                ")
            )
            ->groupBy('order_details.id_order')
            ->get()
            ->keyBy('id_order');

        $recentOrders = $orders->map(function ($order) use ($orderItems) {
            $statusLabels = [
                'accepted' => 'Diterima',
                'ready' => 'Siap',
                'completed' => 'Selesai!',
            ];

            $statusClasses = [
                'accepted' => 'accepted',
                'ready' => 'preparing',
                'completed' => 'completed',
            ];

            return [
                'id' => '#' . $order->id_order,
                'customer' => $order->customer ?? 'Pelanggan',
                'items' => $orderItems[$order->id_order]->items ?? '-',
                'total' => 'Rp' . number_format(
                    $order->total_price,
                    0,
                    ',',
                    '.'
                ),
                'date' => Carbon::parse($order->order_date)->format('d M'),
                'status' => $statusLabels[$order->status]
                    ?? ucfirst($order->status),
                'status_class' => $statusClasses[$order->status]
                    ?? 'accepted',
            ];
        });

        // ======================================
        // 6. PRODUK TERLARIS
        // ======================================

        $productBestSellers = DB::table('order_details')
            ->join('orders', 'order_details.id_order', '=', 'orders.id_order')
            ->join('products', 'order_details.id_product', '=', 'products.id_product')
            ->where('orders.payment_status', 'paid')
            ->whereNotNull('order_details.id_product')
            ->selectRaw("
                CONCAT('product-', products.id_product) as item_id,
                products.name_product as name,
                SUM(order_details.item_qty) as sold
            ")
            ->groupBy('products.id_product', 'products.name_product');

        $customBestSellers = DB::table('order_details')
            ->join('orders', 'order_details.id_order', '=', 'orders.id_order')
            ->join('custom_options', 'order_details.id_custom', '=', 'custom_options.id_custom')
            ->where('orders.payment_status', 'paid')
            ->whereNotNull('order_details.id_custom')
            ->selectRaw("
                CONCAT('custom-', custom_options.id_custom) as item_id,
                custom_options.custom_name as name,
                SUM(order_details.item_qty) as sold
            ")
            ->groupBy('custom_options.id_custom', 'custom_options.custom_name');

        $topSellingData = DB::query()
            ->fromSub(
                $productBestSellers->unionAll($customBestSellers),
                'best_sellers'
            )
            ->select('item_id', 'name')
            ->selectRaw('SUM(sold) as sold')
            ->groupBy('item_id', 'name')
            ->orderByDesc('sold')
            ->limit(4)
            ->get();

        $maxSold = max(1, (int) $topSellingData->max('sold'));

        $topSelling = $topSellingData->map(function ($item) use ($maxSold) {
            return [
                'name' => $item->name,
                'sold' => (int) $item->sold,
                'percent' => (int) round(
                    ($item->sold / $maxSold) * 100
                ),
            ];
        });

        // ======================================
        // 7. PERINGATAN STOK
        // ======================================

        $inventoryAlerts = $allInventory
            ->filter(function ($item) {
                return $item['stock'] <= $item['min_stock'];
            })
            ->sortBy('stock')
            ->take(5)
            ->map(function ($item) {
                return [
                    'name' => $item['name'],
                    'left' => $item['stock'] . ' ' . $item['unit'] . ' tersisa',
                ];
            })
            ->values();

        // ======================================
        // 8. TAMPILKAN DASHBOARD
        // ======================================

        return view('admin-dashboard', compact(
            'statsCards',
            'salesOverviewData',
            'recentOrders',
            'topSelling',
            'inventoryAlerts'
        ));
    }
}
