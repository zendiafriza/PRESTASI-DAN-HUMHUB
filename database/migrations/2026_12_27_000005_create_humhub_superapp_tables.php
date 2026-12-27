<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hh_vendors')) {
            Schema::create('hh_vendors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('store_code', 32)->unique();
                $table->string('store_name');
                $table->string('slug')->unique();
                $table->string('vendor_type', 64)->default('Supplier Kit');
                $table->string('city', 100);
                $table->string('hub_code', 16)->default('JKT');
                $table->string('phone_masked', 32)->default('08xx-xxxx-xxxx');
                $table->string('logo_emoji', 16)->default('🏪');
                $table->text('description')->nullable();
                $table->decimal('rating', 3, 2)->default(4.90);
                $table->unsignedInteger('reviews_count')->default(0);
                $table->string('response_time_label', 48)->default('± 10 menit');
                $table->boolean('verified')->default(true);
                $table->boolean('is_official')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('hh_economy_items', function (Blueprint $table) {
            if (! Schema::hasColumn('hh_economy_items', 'vendor_id')) {
                $table->foreignId('vendor_id')->nullable()->after('id')->constrained('hh_vendors')->nullOnDelete();
            }
            if (! Schema::hasColumn('hh_economy_items', 'stock')) {
                $table->unsignedInteger('stock')->default(50)->after('price_idr');
            }
            if (! Schema::hasColumn('hh_economy_items', 'sold_count')) {
                $table->unsignedInteger('sold_count')->default(0)->after('stock');
            }
            if (! Schema::hasColumn('hh_economy_items', 'rating')) {
                $table->decimal('rating', 3, 2)->default(4.85)->after('sold_count');
            }
            if (! Schema::hasColumn('hh_economy_items', 'reviews_count')) {
                $table->unsignedInteger('reviews_count')->default(0)->after('rating');
            }
            if (! Schema::hasColumn('hh_economy_items', 'original_price_idr')) {
                $table->unsignedBigInteger('original_price_idr')->nullable()->after('price_idr');
            }
            if (! Schema::hasColumn('hh_economy_items', 'is_flash_deal')) {
                $table->boolean('is_flash_deal')->default(false)->after('vendor_verified');
            }
            if (! Schema::hasColumn('hh_economy_items', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('is_flash_deal');
            }
            if (! Schema::hasColumn('hh_economy_items', 'badge_tag')) {
                $table->string('badge_tag', 48)->nullable()->after('is_active');
            }
            if (! Schema::hasColumn('hh_economy_items', 'min_order')) {
                $table->unsignedInteger('min_order')->default(1)->after('weight_kg');
            }
            if (! Schema::hasColumn('hh_economy_items', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('badge_tag')->constrained('users')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('hh_cart_items')) {
            Schema::create('hh_cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('hh_economy_items')->cascadeOnDelete();
                $table->unsignedInteger('qty')->default(1);
                $table->boolean('selected')->default(true);
                $table->string('note', 255)->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'product_id']);
            });
        }

        if (! Schema::hasTable('hh_vouchers')) {
            Schema::create('hh_vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('title');
                $table->string('discount_type', 16)->default('percent'); // percent | fixed | shipping
                $table->unsignedInteger('discount_value')->default(10);
                $table->unsignedBigInteger('min_spend_idr')->default(0);
                $table->unsignedBigInteger('max_discount_idr')->default(500000);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hh_orders')) {
            Schema::create('hh_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_code', 48)->unique();
                $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
                $table->string('segment', 4)->default('N'); // P | N | I
                $table->string('promo_code', 32)->nullable();
                $table->unsignedBigInteger('subtotal_idr')->default(0);
                $table->unsignedBigInteger('discount_idr')->default(0);
                $table->unsignedBigInteger('shipping_fee_idr')->default(0);
                $table->unsignedBigInteger('total_idr')->default(0);
                $table->string('payment_method', 64)->default('PO Organisasi');
                $table->string('origin_hub', 64)->default('Jakarta');
                $table->string('destination_hub', 64)->default('Makassar');
                $table->string('destination_address', 255);
                $table->string('courier_fleet', 64)->default('Lalamove Van');
                $table->decimal('distance_km', 7, 1)->default(18.0);
                $table->string('eta_label', 64)->default('45–60 menit');
                $table->string('status', 48)->default('Menunggu Konfirmasi');
                $table->string('driver_name', 100)->nullable();
                $table->string('driver_plate', 32)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hh_order_items')) {
            Schema::create('hh_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('hh_orders')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('hh_economy_items')->nullOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained('hh_vendors')->nullOnDelete();
                $table->string('product_name');
                $table->string('vendor_name');
                $table->string('icon', 16)->default('📦');
                $table->unsignedBigInteger('unit_price_idr')->default(0);
                $table->unsignedInteger('qty')->default(1);
                $table->unsignedSmallInteger('weight_kg')->default(0);
                $table->unsignedBigInteger('line_total_idr')->default(0);
                $table->string('seller_status', 32)->default('Baru'); // Baru | Diproses | Siap Kirim | Terkirim
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hh_shipments')) {
            Schema::create('hh_shipments', function (Blueprint $table) {
                $table->id();
                $table->string('tracking_code', 48)->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('hh_orders')->nullOnDelete();
                $table->string('service_type', 64)->default('Lalamove Van');
                $table->string('fleet_code', 24)->default('van');
                $table->string('pickup_hub', 64);
                $table->string('pickup_address', 255);
                $table->string('dropoff_hub', 64);
                $table->string('dropoff_address', 255);
                $table->string('cargo_desc', 255);
                $table->unsignedInteger('weight_kg')->default(25);
                $table->decimal('distance_km', 7, 1)->default(15.0);
                $table->unsignedBigInteger('price_idr')->default(85000);
                $table->string('eta_label', 64)->default('40–55 menit');
                $table->string('priority', 32)->default('Reguler');
                $table->string('driver_name', 100);
                $table->string('driver_vehicle', 100);
                $table->string('driver_plate', 32);
                $table->decimal('driver_rating', 3, 2)->default(4.92);
                $table->string('status', 48)->default('Menuju Pickup');
                $table->unsignedTinyInteger('progress_pct')->default(25);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hh_product_reviews')) {
            Schema::create('hh_product_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('hh_economy_items')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reviewer_name', 120);
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('comment');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hh_product_reviews');
        Schema::dropIfExists('hh_shipments');
        Schema::dropIfExists('hh_order_items');
        Schema::dropIfExists('hh_orders');
        Schema::dropIfExists('hh_vouchers');
        Schema::dropIfExists('hh_cart_items');
        Schema::table('hh_economy_items', function (Blueprint $table) {
            $cols = ['vendor_id', 'stock', 'sold_count', 'rating', 'reviews_count', 'original_price_idr', 'is_flash_deal', 'is_active', 'badge_tag', 'min_order', 'created_by'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('hh_economy_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('hh_vendors');
    }
};
