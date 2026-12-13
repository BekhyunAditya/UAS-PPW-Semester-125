<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('role_name', 50)->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('password');
            $table->foreignId('role_id')->nullable()->after('phone')->constrained('roles')->nullOnDelete();
            $table->string('status', 20)->default('active')->after('role_id');
        });

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 50);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->unsignedInteger('point_balance')->default(0);
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('company_name', 150);
            $table->string('verify_status', 20)->default('pending');
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 150)->nullable();
            $table->string('subtitle', 255)->nullable();
            $table->string('discount_type', 20)->default('fixed');
            $table->decimal('discount', 12, 2);
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->decimal('min_booking', 12, 2)->default(0);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('slug', 160)->unique();
            $table->string('property_type', 20)->default('villa');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->text('address');
            $table->string('city', 100);
            $table->string('region', 100)->nullable();
            $table->unsignedTinyInteger('bedrooms')->default(2);
            $table->unsignedTinyInteger('max_guests')->default(4);
            $table->boolean('featured')->default(false);
            $table->string('status', 20)->default('pending');
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('wisata_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('slug', 160)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('location', 150);
            $table->string('region', 100);
            $table->decimal('ticket_price', 12, 2);
            $table->string('open_hours', 60);
            $table->string('image_url', 255);
            $table->text('facilities_json')->nullable();
            $table->boolean('featured')->default(false);
            $table->string('status', 20)->default('active');
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hotel_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->string('photo_url', 255);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->string('room_name', 100);
            $table->string('room_type', 50);
            $table->decimal('base_price', 12, 2);
            $table->unsignedTinyInteger('capacity')->default(2);
            $table->timestamps();
        });

        Schema::create('hotel_facilities', function (Blueprint $table) {
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->primary(['hotel_id', 'facility_id']);
        });

        Schema::create('room_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('available_qty')->default(0);
            $table->decimal('price', 12, 2);
            $table->timestamps();
            $table->unique(['room_id', 'date']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('item_type', 20)->default('villa');
            $table->foreignId('room_id')->nullable()->constrained('rooms')->restrictOnDelete();
            $table->foreignId('wisata_id')->nullable()->constrained('wisata_destinations')->restrictOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedInteger('guests')->default(1);
            $table->text('notes')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->decimal('total_price', 12, 2);
            $table->string('status', 20)->default('pending');
            $table->dateTime('hold_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('midtrans_order_id', 100)->nullable()->unique();
            $table->string('midtrans_transaction_id', 100)->nullable()->unique();
            $table->string('payment_ref', 80)->nullable()->unique();
            $table->decimal('amount', 12, 2);
            $table->string('method', 50)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('transaction_status', 30)->default('pending');
            $table->string('fraud_status', 30)->nullable();
            $table->string('snap_token', 255)->nullable();
            $table->dateTime('pay_date')->nullable();
            $table->dateTime('payment_time')->nullable();
            $table->timestamps();
        });

        Schema::create('cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('requested_by_customer_id')->constrained('customers')->restrictOnDelete();
            $table->text('reason');
            $table->decimal('refund_amt', 12, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('subject', 150);
            $table->text('message');
            $table->string('status', 20)->default('open');
            $table->foreignId('handled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->text('reply_comment')->nullable();
            $table->dateTime('reply_date')->nullable();
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('earnings_amount', 12, 2);
            $table->decimal('platform_share', 12, 2);
            $table->timestamps();
        });
    }

    public function down()
    {
        foreach ([
            'commissions', 'reviews', 'complaints', 'cancellations',
            'payments', 'bookings', 'room_inventory', 'hotel_facilities',
            'rooms', 'hotel_photos', 'wisata_destinations', 'hotels',
            'vouchers', 'partners', 'customers', 'facilities',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['phone', 'status']);
        });

        Schema::dropIfExists('roles');
    }
};
