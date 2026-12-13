<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $today = \Carbon\Carbon::today()->toDateString();
        $vouchers = Voucher::where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data voucher berhasil diambil.',
            'data' => $vouchers,
        ]);
    }

    public function adminIndex()
    {
        $vouchers = Voucher::orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'message' => 'Seluruh data voucher admin berhasil diambil.',
            'data' => $vouchers,
        ]);
    }

    public function show($id)
    {
        $today = \Carbon\Carbon::today()->toDateString();
        $voucher = Voucher::where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->find($id);
        if (!$voucher) {
            return response()->json([
                'success' => false,
                'message' => 'Voucher tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $voucher,
        ]);
    }

    public function validateCode(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric|min:0',
        ]);

        $code = strtoupper(trim($data['code']));
        $voucher = Voucher::where('code', $code)->first();

        if (!$voucher) {
            return response()->json([
                'success' => false,
                'message' => 'Kode voucher tidak ditemukan.',
            ], 404);
        }

        $subtotal = (float) $data['subtotal'];
        $error = $voucher->validateUsage($subtotal);
        if ($error) {
            return response()->json([
                'success' => false,
                'message' => $error,
            ], 422);
        }

        $discount = $voucher->calculateDiscount($subtotal);

        return response()->json([
            'success' => true,
            'message' => 'Voucher dapat digunakan.',
            'data' => [
                'voucher' => $voucher,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'final_total' => max(0, $subtotal - $discount),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code',
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'discount_type' => 'required|in:fixed,percent',
            'discount' => 'required|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_booking' => 'nullable|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'sometimes|in:active,draft,inactive',
        ]);

        if ($data['discount_type'] === 'percent' && (float) $data['discount'] > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Diskon persentase tidak boleh lebih dari 100%.',
            ], 422);
        }

        $data['code'] = strtoupper(trim($data['code']));
        $data['min_booking'] = $data['min_booking'] ?? 0;
        $data['status'] = $data['status'] ?? 'active';
        $data['created_by_id'] = $request->user()->id;

        $voucher = Voucher::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil dibuat.',
            'data' => $voucher,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $voucher = Voucher::findOrFail($id);

        $data = $request->validate([
            'code' => 'sometimes|required|string|max:50|unique:vouchers,code,' . $voucher->id,
            'title' => 'sometimes|required|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'discount_type' => 'sometimes|required|in:fixed,percent',
            'discount' => 'sometimes|required|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_booking' => 'nullable|numeric|min:0',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'status' => 'sometimes|in:active,draft,inactive',
        ]);

        $effectiveType = $data['discount_type'] ?? $voucher->discount_type;
        $effectiveDiscount = (float) ($data['discount'] ?? $voucher->discount);
        if ($effectiveType === 'percent' && $effectiveDiscount > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Diskon persentase tidak boleh lebih dari 100%.',
            ], 422);
        }

        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        $voucher->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil diperbarui.',
            'data' => $voucher->fresh(),
        ]);
    }

    public function destroy(int $id)
    {
        Voucher::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil dihapus.',
        ]);
    }
}
