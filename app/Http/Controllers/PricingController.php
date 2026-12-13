<?php

namespace App\Http\Controllers;

use App\Models\Products;
use App\Models\custom_options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PricingController extends Controller
{
    // ==========================================
    // MENAMPILKAN DATA PRICING
    // ==========================================
    public function index()
    {
        $products = Products::orderBy('name_product')->get();

        // Flower, Wrapper, dan Accessory diambil
        // dari tabel custom_options.
        // Ribbon lama tetap dianggap sebagai Accessory.
        $customOptions = custom_options::whereIn(
            'option_category',
            ['flower', 'wrapper', 'accessory', 'ribbon']
        )
            ->orderBy('custom_name')
            ->get();

        $pricingItems = collect();

        // ======================================
        // BOUQUET DARI PRODUCTS
        // ======================================
        foreach ($products as $product) {
            $pricingItems->push([
                'id' => $product->id_product,
                'type' => 'product',
                'name' => $product->name_product,
                'category' => strtolower($product->category ?? '') === 'wrapper'
                    ? 'Wrapper'
                    : 'Bouquet',
                'cost' => $product->cost_price,
                'price' => $product->product_price,
                'discount' => $product->discount_percent,
            ]);
        }

        // ======================================
        // FLOWER, WRAPPER, ACCESSORY
        // DARI CUSTOM_OPTIONS
        // ======================================
        foreach ($customOptions as $item) {
            $category = match (strtolower($item->option_category)) {
                'flower' => 'Flower',
                'wrapper' => 'Wrapper',
                'accessory', 'ribbon' => 'Accessory',
                default => 'Accessory',
            };

            $pricingItems->push([
                'id' => $item->id_custom,
                'type' => 'custom_option',
                'name' => $item->custom_name,
                'category' => $category,
                'cost' => $item->cost_price,
                'price' => $item->custom_price,
                'discount' => $item->discount_percent,
            ]);
        }

        // ======================================
        // HITUNG HARGA AKHIR DAN MARGIN
        // ======================================
        // Menggunakan discount_percent milik setiap item.
        $pricingItems = $pricingItems->map(function ($item) {
            $discount = (int) ($item['discount'] ?? 0);

            $finalPrice = round(
                $item['price'] * (1 - $discount / 100)
            );

            $finalMargin = $finalPrice > 0
                ? round(
                    (($finalPrice - $item['cost']) / $finalPrice) * 100
                )
                : 0;

            $item['final_price'] = $finalPrice;
            $item['final_margin'] = $finalMargin;

            return $item;
        });

        return view('admin-pricing', compact('pricingItems'));
    }


    // ==========================================
    // EDIT HARGA SATUAN
    // ==========================================
    public function updatePrice(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'required|string|max:10',
            'item_type' => 'required|in:product,custom_option',
            'cost_price' => 'required|integer|min:0',
            'selling_price' => 'required|integer|min:0',
            'discount_percent' => 'required|integer|min:0|max:90',
        ]);

        if ($validated['item_type'] === 'product') {

            // Update harga Bouquet di tabel products.
            $item = Products::where(
                'id_product',
                $validated['item_id']
            )
                ->where(function ($query) {
                    $query->whereNull('category')
                        ->orWhere('category', '!=', 'wrapper');
                })
                ->firstOrFail();

            $item->cost_price = $validated['cost_price'];
            $item->product_price = $validated['selling_price'];
            $item->discount_percent = $validated['discount_percent'];

        } else {

            // Update harga Flower, Wrapper, atau Accessory.
            $item = custom_options::where(
                'id_custom',
                $validated['item_id']
            )
                ->whereIn('option_category', [
                    'flower',
                    'wrapper',
                    'accessory',
                    'ribbon'
                ])
                ->firstOrFail();

            $item->cost_price = $validated['cost_price'];
            $item->custom_price = $validated['selling_price'];
            $item->discount_percent = $validated['discount_percent'];
        }

        $item->save();

        return redirect()
            ->route('admin-pricing')
            ->with('success', 'Harga produk berhasil diperbarui!');
    }


    // ==========================================
    // ATUR HARGA MASSAL
    // ==========================================
    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|in:all,Bouquet,Flower,Wrapper,Accessory',
            'percent' => 'required|numeric|min:-90|max:300|not_in:0',
        ]);

        $category = $validated['category'];
        $percent = $validated['percent'];

        DB::transaction(function () use ($category, $percent) {

            // Perhitungan harga dengan pembulatan Rp1.000.
            $adjustPrice = function ($price) use ($percent) {
                return max(
                    1000,
                    round(
                        ($price * (1 + $percent / 100)) / 1000
                    ) * 1000
                );
            };

            // ======================================
            // UPDATE BOUQUET DARI PRODUCTS
            // ======================================
           // Update produk lama dari tabel products
            if (in_array($category, ['all', 'Bouquet', 'Wrapper'])) {

                $productsQuery = Products::query();

                if ($category === 'Bouquet') {
                    $productsQuery->where(function ($query) {
                        $query->whereNull('category')
                            ->orWhere('category', '!=', 'wrapper');
                    });
                } elseif ($category === 'Wrapper') {
                    $productsQuery->where('category', 'wrapper');
                }

                $products = $productsQuery->get();

                foreach ($products as $product) {
                    $product->product_price = $adjustPrice($product->product_price);
                    $product->save();
                }
            }
            // ======================================
            // UPDATE FLOWER, WRAPPER, ACCESSORY
            // DARI CUSTOM_OPTIONS
            // ======================================
            $optionCategories = match ($category) {
                'Flower' => ['flower'],
                'Wrapper' => ['wrapper'],
                'Accessory' => ['accessory', 'ribbon'],
                'all' => ['flower', 'wrapper', 'accessory', 'ribbon'],
                default => [],
            };

            if (!empty($optionCategories)) {

                $items = custom_options::whereIn(
                    'option_category',
                    $optionCategories
                )->get();

                foreach ($items as $item) {
                    $item->custom_price = $adjustPrice(
                        $item->custom_price
                    );

                    $item->save();
                }
            }
        });

        return redirect()
            ->route('admin-pricing')
            ->with('success', 'Harga massal berhasil diperbarui!');
    }
}