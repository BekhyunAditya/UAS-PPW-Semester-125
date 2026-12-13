<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Facility;
use App\Models\Hotel;
use App\Models\HotelPhoto;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WisataDestination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $roles = [];
        foreach (['Customer', 'Partner', 'Admin', 'Super_Admin', 'Customer_Support'] as $name) {
            $roles[$name] = Role::firstOrCreate(['role_name' => $name]);
        }

        $password = Hash::make('password123');

        $createUser = function (string $email, string $name, string $phone, int $roleId) use ($password): User {
            $u = User::where('email', $email)->first();
            if ($u) {
                return $u;
            }
            $u = new User([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'phone' => $phone,
            ]);
            $u->role_id = $roleId;
            $u->status = 'active';
            $u->save();
            return $u;
        };

        $createUser('superadmin@tripstay.test', 'Super Admin TripStay', '081200000001', $roles['Super_Admin']->id);
        $admin = $createUser('admin@tripstay.test', 'Admin Verifikasi TripStay', '081200000002', $roles['Admin']->id);
        $partnerUser = $createUser('partner.nusantara@tripstay.test', 'Partner Nusantara Stay', '081200000004', $roles['Partner']->id);

        $partner = Partner::firstOrCreate(['user_id' => $partnerUser->id], [
            'company_name' => 'PT Nusantara Villa Hospitality',
            'verify_status' => 'verified',
            'verified_by_admin_id' => $admin->id,
        ]);

        $customerUser = $createUser('naufal@tripstay.test', 'Muhammad Naufal', '081234567890', $roles['Customer']->id);

        $customer = Customer::firstOrCreate(['user_id' => $customerUser->id], [
            'full_name' => 'Muhammad Naufal',
            'point_balance' => 250,
        ]);

        $wifi = Facility::firstOrCreate(['name' => 'Wi-Fi'], ['type' => 'Umum']);
        $ac = Facility::firstOrCreate(['name' => 'AC'], ['type' => 'Kamar']);

        $villa = Hotel::firstOrCreate(['slug' => 'villa-sunset-view'], [
            'partner_id' => $partner->id,
            'property_type' => 'villa',
            'name' => 'Villa Sunset View',
            'description' => 'Villa nyaman dengan pemandangan lembah Puncak.',
            'address' => 'Jl. Raya Puncak Km 84, Cisarua',
            'city' => 'Puncak, Bogor',
            'region' => 'Jawa Barat',
            'bedrooms' => 3,
            'max_guests' => 6,
            'featured' => true,
            'status' => 'active',
            'verified_by_admin_id' => $admin->id,
        ]);

        HotelPhoto::firstOrCreate(['hotel_id' => $villa->id, 'photo_url' => '/images/villa-sunset.jpg'], ['is_primary' => true]);
        $villa->facilities()->syncWithoutDetaching([$wifi->id, $ac->id]);

        $room = Room::firstOrCreate(['hotel_id' => $villa->id, 'room_name' => 'Unit Utama Sunset View (3 Kamar)'], [
            'room_type' => 'Entire Villa',
            'base_price' => 1500000,
            'capacity' => 6,
        ]);

        $wisata = WisataDestination::firstOrCreate(['slug' => 'pantai-dreamland'], [
            'partner_id' => $partner->id,
            'name' => 'Pantai Dreamland',
            'description' => 'Pantai pasir putih di balik tebing Pecatu.',
            'location' => 'Pecatu, Bali',
            'region' => 'Bali',
            'ticket_price' => 25000,
            'open_hours' => '07.00 - 18.00 WITA',
            'image_url' => '/images/wisata-dreamland.jpg',
            'facilities_json' => ['Parkir', 'Toilet & Bilas'],
            'featured' => true,
            'status' => 'active',
            'verified_by_admin_id' => $admin->id,
        ]);

        $voucher = Voucher::firstOrCreate(['code' => 'WEEKEND10'], [
            'title' => 'Diskon 10% Akhir Pekan',
            'subtitle' => 'Potongan 10% maksimal Rp 250.000',
            'discount_type' => 'percent',
            'discount' => 10,
            'max_discount' => 250000,
            'min_booking' => 1000000,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(60)->toDateString(),
            'status' => 'active',
            'created_by_id' => $admin->id,
        ]);

        $booking = Booking::firstOrCreate(['booking_code' => 'TS-VL-SEED-001'], [
            'customer_id' => $customer->id,
            'item_type' => 'villa',
            'room_id' => $room->id,
            'voucher_id' => $voucher->id,
            'check_in' => now()->subDays(10)->toDateString(),
            'check_out' => now()->subDays(8)->toDateString(),
            'guests' => 4,
            'subtotal' => 3000000,
            'discount_amount' => 250000,
            'service_fee' => 25000,
            'total_price' => 2775000,
            'status' => 'completed',
        ]);

        Payment::firstOrCreate(['booking_id' => $booking->id, 'midtrans_order_id' => 'TS-SEED-001'], [
            'payment_ref' => 'PAY-SEED-001',
            'amount' => 2775000,
            'method' => 'QRIS',
            'payment_type' => 'qris',
            'status' => 'paid',
            'transaction_status' => 'settlement',
            'pay_date' => now()->subDays(10),
        ]);

        Review::firstOrCreate(['booking_id' => $booking->id], [
            'customer_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Villa bersih dan pemandangan bagus.',
        ]);
    }
}
