<?php

namespace App\Http\Controllers;

use App\Models\Products;

class CatalogController extends Controller
{
    public function home()
    {
        $featuredProducts = Products::withCount('orderDetails')
            ->orderByDesc('order_details_count')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        return view('beranda', compact('featuredProducts'));
    }

    public function index()
    {
        $products = Products::orderBy('name_product')->get();
        return view('katalog', compact('products'));
    }
}