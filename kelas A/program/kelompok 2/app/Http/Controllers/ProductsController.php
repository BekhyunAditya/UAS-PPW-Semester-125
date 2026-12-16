<?php

namespace App\Http\Controllers;

use App\Models\Products;
use App\Models\custom_options;
use Illuminate\Http\Request;

class ProductsController extends Controller
{
    public function index()
    {
        $bouquets = Products::orderBy('name_product')
            ->get()
            ->map(function ($item) {
                return (object) [
                    'id_product'    => $item->id_product,
                    'source_type'   => 'product',
                    'name_product'  => $item->name_product,
                    'product_price' => $item->product_price,
                    'description'   => $item->description,
                    'img_product'   => $item->img_product,
                    'category'      => 'buket',
                    'status'        => $item->status ?? 'available',
                ];
            });

        $customOptions = custom_options::whereIn(
                'option_category',
                ['flower', 'wrapper', 'accessory', 'ribbon']
            )
            ->orderBy('custom_name')
            ->get()
            ->map(function ($item) {
                $category = match (strtolower($item->option_category)) {
                    'flower'              => 'bunga-satuan',
                    'wrapper'             => 'wrapper',
                    'accessory', 'ribbon' => 'accessory',
                    default              => $item->option_category,
                };

                return (object) [
                    'id_product'    => $item->id_custom,
                    'source_type'   => 'custom_option',
                    'name_product'  => $item->custom_name,
                    'product_price' => $item->custom_price,
                    'description'   => $item->description,
                    'img_product'   => $item->img_option,
                    'category'      => $category,
                    'status'        => $item->is_available ? 'available' : 'out',
                ];
            });

        $products = $bouquets->concat($customOptions)->sortBy('name_product')->values();

        return view('admin-catalog', compact('products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_product'  => 'required|string|max:100',
            'product_price' => 'required|integer|min:0',
            'category'      => 'required|in:buket,bunga-satuan,wrapper,accessory',
            'status'        => 'required|in:available,best,low,out',
            'description'   => 'nullable|string',
            'img_product'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $image = $request->hasFile('img_product')
            ? $this->uploadImage($request->file('img_product'))
            : null;

        if ($validated['category'] === 'buket') {

            if (strlen($validated['name_product']) > 50) {
                return back()
                    ->withErrors(['name_product' => 'Nama Bouquet maksimal 50 karakter.'])
                    ->withInput();
            }

            Products::create([
                'id_product'    => $this->generateProductId(),
                'name_product'  => $validated['name_product'],
                'description'   => $validated['description'] ?? null,
                'product_price' => $validated['product_price'],
                'img_product'   => $image,
                'category'      => 'buket',
                'status'        => $validated['status'],
                'is_available'  => $validated['status'] !== 'out',
            ]);

        } else {
            $optionCategory = match ($validated['category']) {
                'bunga-satuan' => 'flower',
                'wrapper'      => 'wrapper',
                'accessory'    => 'accessory',
            };

            custom_options::create([
                'id_custom'       => $this->generateCustomId($optionCategory),
                'option_category' => $optionCategory,
                'custom_name'     => $validated['name_product'],
                'description'     => $validated['description'] ?? null,
                'custom_price'    => $validated['product_price'],
                'img_option'      => $image,
                'is_available'    => $validated['status'] !== 'out',
            ]);
        }

        return redirect()
            ->route('admin-catalog')
            ->with('success', 'Barang berhasil ditambahkan!');
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name_product'  => 'required|string|max:100',
            'product_price' => 'required|integer|min:0',
            'category'      => 'required|in:buket,bunga-satuan,wrapper,accessory',
            'status'        => 'required|in:available,best,low,out',
            'description'   => 'nullable|string',
            'img_product'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if (str_starts_with($id, 'PRD')) {

            if ($validated['category'] !== 'buket') {
                return back()
                    ->withErrors(['category' => 'Jenis Bouquet tidak bisa diubah jadi bahan Custom Bouquet.'])
                    ->withInput();
            }

            if (strlen($validated['name_product']) > 50) {
                return back()
                    ->withErrors(['name_product' => 'Nama Bouquet maksimal 50 karakter.'])
                    ->withInput();
            }

            $product  = Products::findOrFail($id);
            $oldImage = $product->img_product;

            $product->name_product  = $validated['name_product'];
            $product->product_price = $validated['product_price'];
            $product->description   = $validated['description'] ?? null;
            $product->category      = 'buket';
            $product->status        = $validated['status'];
            $product->is_available  = $validated['status'] !== 'out';

            if ($request->hasFile('img_product')) {
                $product->img_product = $this->uploadImage($request->file('img_product'));
            }

            $product->save();

            if ($request->hasFile('img_product') && $oldImage && file_exists(public_path('images/' . $oldImage))) {
                @unlink(public_path('images/' . $oldImage));
            }

        } else {
            $item = custom_options::findOrFail($id);

            $optionCategory = match ($validated['category']) {
                'bunga-satuan' => 'flower',
                'wrapper'      => 'wrapper',
                'accessory'    => 'accessory',
                default        => null,
            };

            if (!$optionCategory) {
                abort(422, 'Kategori barang tidak valid.');
            }

            $oldImage = $item->img_option;

            $item->option_category = $optionCategory;
            $item->custom_name     = $validated['name_product'];
            $item->custom_price    = $validated['product_price'];
            $item->description     = $validated['description'] ?? null;
            $item->is_available    = $validated['status'] !== 'out';

            if ($request->hasFile('img_product')) {
                $item->img_option = $this->uploadImage($request->file('img_product'));
            }

            $item->save();

            if ($request->hasFile('img_product') && $oldImage && file_exists(public_path('images/' . $oldImage))) {
                @unlink(public_path('images/' . $oldImage));
            }
        }

        return redirect()
            ->route('admin-catalog')
            ->with('success', 'Barang berhasil diperbarui!');
    }

    public function destroy(string $id)
    {
        if (str_starts_with($id, 'PRD')) {
            $item  = Products::findOrFail($id);
            $image = $item->img_product;
        } else {
            $item  = custom_options::findOrFail($id);
            $image = $item->img_option;
        }

        if ($item->orderDetails()->exists()) {
            return redirect()
                ->route('admin-catalog')
                ->with('error', 'Barang tidak dapat dihapus karena sudah dipakai di riwayat pesanan.');
        }

        $item->delete();

        if ($image && file_exists(public_path('images/' . $image))) {
            @unlink(public_path('images/' . $image));
        }

        return redirect()
            ->route('admin-catalog')
            ->with('success', 'Barang berhasil dihapus!');
    }

    private function generateProductId(): string
    {
        $last = Products::orderBy('id_product', 'desc')->first();
        if (!$last) return 'PRD001';
        $number = (int) substr($last->id_product, 3);
        return 'PRD' . str_pad($number + 1, 3, '0', STR_PAD_LEFT);
    }

    private function generateCustomId(string $category): string
    {
        $prefix = match ($category) {
            'flower'    => 'FLW',
            'wrapper'   => 'WRP',
            'accessory' => 'ACC',
            default     => 'OPT',
        };

        $last = custom_options::where('id_custom', 'like', $prefix . '%')
            ->orderBy('id_custom', 'desc')
            ->first();

        $number = $last ? (int) substr($last->id_custom, strlen($prefix)) + 1 : 1;

        return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    private function uploadImage($file): string
    {
        $filename = 'produk_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('images'), $filename);
        return $filename;
    }
}