<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::with('user')->orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data customer berhasil diambil.',
            'data' => $customers,
        ]);
    }

    public function show(int $id)
    {
        $customer = Customer::with(['user', 'bookings'])->find($id);
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $customer,
        ]);
    }
}
