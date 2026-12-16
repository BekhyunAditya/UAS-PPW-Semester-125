<?php

namespace App\Http\Controllers;

use App\Models\Products;
use App\Models\custom_options;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    // ==========================================
    // MENAMPILKAN DATA INVENTORY
    // ==========================================
    public function index()
    {
        // Bouquet diambil dari products.
        // Wrapper lama di products tidak ditampilkan.
        $products = Products::where(function ($query) {
            $query->whereNull('category')
                ->orWhere('category', '!=', 'wrapper');
        })
        ->orderBy('name_product')
        ->get();

    // Flower, Wrapper, dan Accessory dari custom_options.
        $customOptions = custom_options::whereIn(
            'option_category',
            ['flower', 'wrapper', 'accessory', 'ribbon']
        )
            ->orderBy('custom_name')
            ->get();

        $stockItems = collect();
           

        // Data Bouquet.
        foreach ($products as $product) {
            $stockItems->push([
                'id' => $product->id_product,
                'type' => 'product',
                'name' => $product->name_product,
                'category' => 'Bouquet',
                'stock' => (int) $product->stock,
                'min_stock' => (int) $product->min_stock,
                'unit' => 'Produk',
            ]);
        }

      // Data Flower, Wrapper, dan Accessory.
        foreach ($customOptions as $item) {
            $category = match (strtolower($item->option_category)) {
                'flower' => 'Flower',
                'wrapper' => 'Wrapper',
                'accessory', 'ribbon' => 'Accessory',
                default => 'Accessory',
            };

            $stockItems->push([
                'id' => $item->id_custom,
                'type' => 'custom_option',
                'name' => $item->custom_name,
                'category' => $category,
                'stock' => (int) $item->stock,
                'min_stock' => (int) $item->min_stock,
                'unit' => $item->unit ?? 'pcs',
            ]);
        }

        // ======================================
        // RINGKASAN STOK
        // ======================================

        $totalStock = $stockItems->count();

        $lowStock = $stockItems->filter(function ($item) {
            return $item['stock'] > 0
                && $item['stock'] <= $item['min_stock'];
        })->count();

        $emptyStock = $stockItems->filter(function ($item) {
            return $item['stock'] <= 0;
        })->count();

        $restockStock = $lowStock + $emptyStock;

        $stockSummary = [
            [
                'id' => 'summaryTotal',
                'label' => 'Total produk',
                'value' => $totalStock,
            ],
            [
                'id' => 'summaryLow',
                'label' => 'Stok rendah',
                'value' => $lowStock,
            ],
            [
                'id' => 'summaryEmpty',
                'label' => 'Stok habis',
                'value' => $emptyStock,
            ],
            [
                'id' => 'summaryRestock',
                'label' => 'Perlu restock',
                'value' => $restockStock,
            ],
        ];

        return view('admin-inventory', compact(
            'stockItems',
            'stockSummary',
            'products',
            'customOptions'
        ));
    }


    // ==========================================
    // MENGATUR STOK BARANG DARI CATALOG
    // ==========================================
    public function addStock(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|in:Bouquet,Flower,Wrapper,Accessory',
            'item_id' => 'required|string|max:10',
            'stock' => 'required|integer|min:0',
            'min_stock' => 'required|integer|min:0',
        ]);

        if ($validated['category'] === 'Bouquet') {

            // Bouquet: update products.
            $item = Products::where(
                'id_product',
                $validated['item_id']
            )->firstOrFail();

            $item->stock = $validated['stock'];
            $item->min_stock = $validated['min_stock'];

            $this->syncProductStatus($item);

        } else {

            // Flower / Wrapper: update custom_options.
            $optionCategory = strtolower($validated['category']);

            $item = custom_options::where(
                'id_custom',
                $validated['item_id']
            )
            ->where('option_category', $optionCategory)
            ->firstOrFail();

            $item->stock = $validated['stock'];
            $item->min_stock = $validated['min_stock'];

            // Ketersediaan mengikuti stok.
            $item->is_available = $item->stock > 0;

        }

        $item->save();

        return redirect()
            ->route('admin-inventory')
            ->with('success', 'Stok berhasil diperbarui!');
    }


    // ==========================================
    // RESTOCK BARANG
    // ==========================================
    public function restock(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|string|max:10',
            'type' => 'required|in:product,custom_option',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validated['type'] === 'product') {

            $item = Products::where(
                'id_product',
                $validated['id']
            )->firstOrFail();

            $item->stock += $validated['quantity'];

            $this->syncProductStatus($item);

        } else {

            $item = custom_options::where(
                'id_custom',
                $validated['id']
            )->firstOrFail();

            $item->stock += $validated['quantity'];
            $item->is_available = $item->stock > 0;
        }

        $item->save();

        return redirect()
            ->route('admin-inventory')
            ->with('success', 'Stok berhasil ditambahkan!');
    }


    // ==========================================
    // MENYAMAKAN STATUS BOUQUET
    // ==========================================
    private function syncProductStatus(Products $product): void
    {
        $product->is_available = $product->stock > 0;

        if ($product->stock <= 0) {
            $product->status = 'out';
        } elseif ($product->stock <= $product->min_stock) {
            $product->status = 'low';
        } elseif ($product->status !== 'best') {
            $product->status = 'available';
        }
    }
}
