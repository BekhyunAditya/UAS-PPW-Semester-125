<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Orders;

class OrdersSeeder extends Seeder
{
    public function run(): void
    {
        Orders::create([
            'id_order'           => 'ORD001',
            'id_user'            => 'USR002',
            'order_type'         => 'catalog',
            'fulfillment_method' => 'delivery',
            'delivery_address'   => 'Jl. Melati No. 12, Jakarta',
            'status'             => 'diterima',
            'payment_status'     => 'unpaid',
            'total_price'        => 150000,
            'order_date'         => '2026-11-29 08:30:00',
        ]);

        Orders::create([
            'id_order'           => 'ORD002',
            'id_user'            => 'USR002',
            'order_type'         => 'custom',
            'fulfillment_method' => 'pickup',
            'delivery_address'   => null,
            'status'             => 'dikerjakan',
            'payment_status'     => 'paid',
            'total_price'        => 85000,
            'order_date'         => '2026-12-01 09:15:00',
        ]);
    }
}