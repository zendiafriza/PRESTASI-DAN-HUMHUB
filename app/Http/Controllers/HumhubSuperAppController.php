<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SparkNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HumhubSuperAppController extends Controller
{
    public static function fleetCatalog(): array
    {
        return [
            ['code' => 'motor', 'label' => 'GoSend Instan', 'vehicle' => 'Motor Box Cepat', 'icon' => '🛵', 'maxKg' => 25, 'baseFee' => 15000, 'perKm' => 2500, 'etaBase' => '20–35 menit', 'desc' => 'Dokumen, P3K darurat, obat & kit ringan dalam kota.'],
            ['code' => 'van', 'label' => 'Lalamove Van', 'vehicle' => 'Blind Van 800 kg', 'icon' => '🚐', 'maxKg' => 800, 'baseFee' => 55000, 'perKm' => 4500, 'etaBase' => '40–60 menit', 'desc' => 'Kit higiene, tas siaga, perlengkapan sekolah & logistik aman cuaca.'],
            ['code' => 'pickup', 'label' => 'Lalamove Pickup', 'vehicle' => 'Pickup Bak / Box 1,2 ton', 'icon' => '🛻', 'maxKg' => 1200, 'baseFee' => 75000, 'perKm' => 5500, 'etaBase' => '50–75 menit', 'desc' => 'Tenda posko, filter air, genset & kargo ukuran sedang.'],
            ['code' => 'engkel', 'label' => 'Kargo Engkel', 'vehicle' => 'Truk Engkel 4 Roda (2,5 ton)', 'icon' => '🚚', 'maxKg' => 2500, 'baseFee' => 185000, 'perKm' => 8500, 'etaBase' => '2–4 jam', 'desc' => 'Pengiriman antar kota/kabupaten untuk suplai massal posko.'],
            ['code' => 'wingbox', 'label' => 'Konvoi Darurat', 'vehicle' => 'Truk Besar / Tangki Air (8 ton)', 'icon' => '🚛', 'maxKg' => 8000, 'baseFee' => 420000, 'perKm' => 14000, 'etaBase' => '4–8 jam', 'desc' => 'Distribusi besar lintas provinsi, huntara & truk tangki air bersih.'],
        ];
    }

    public static function estimateShipping(string $fleetCode, string $origin, string $dest, string $priority = 'Reguler'): array
    {
        $fleets = collect(self::fleetCatalog())->keyBy('code');
        $f = $fleets->get($fleetCode) ?? $fleets->get('van');
        $sameCity = strtolower(trim($origin)) === strtolower(trim($dest));
        $hashSeed = abs(crc32(strtolower($origin . '->' . $dest))) % 45;
        $distanceKm = $sameCity ? round(6 + ($hashSeed % 16), 1) : round(18 + $hashSeed * 1.4, 1);
        $prioMult = match ($priority) {
            'Darurat ER' => 1.25,
            'Kilat Siaga' => 1.15,
            default => 1.0,
        };
        $price = (int) round(($f['baseFee'] + ($distanceKm * $f['perKm'])) * $prioMult / 1000) * 1000;
        $eta = $sameCity ? $f['etaBase'] : ($distanceKm > 55 ? '3–6 jam' : '1,5–2,5 jam');

        return [
            'fleet' => $f,
            'distance_km' => $distanceKm,
            'price_idr' => $price,
            'eta_label' => $eta,
        ];
    }

    private function pickDriver(string $fleetCode): array
    {
        $drivers = [
            ['Hendra Saputra', 'BK 8842 HH', 4.95],
            ['Rizky Hidayat', 'B 4190 SGH', 4.98],
            ['Agus Pranoto', 'B 9321 KRM', 4.91],
            ['Dedi Kurniawan', 'DD 8104 LLM', 4.94],
            ['Fajar Ramadhan', 'L 9042 VDR', 4.96],
        ];
        $pick = $drivers[array_rand($drivers)];
        $vehicle = collect(self::fleetCatalog())->firstWhere('code', $fleetCode)['vehicle'] ?? 'Blind Van';
        return [
            'name' => $pick[0],
            'plate' => $pick[1],
            'rating' => $pick[2],
            'vehicle' => $vehicle,
        ];
    }

    private function calcDiscount(int $subtotal, int $shippingFee, ?string $promoCode): array
    {
        if (! $promoCode) {
            return ['code' => null, 'discount' => 0, 'shippingDiscount' => 0, 'label' => null];
        }
        $v = DB::table('hh_vouchers')->where('code', strtoupper(trim($promoCode)))->where('is_active', true)->first();
        if (! $v || $subtotal < (int) $v->min_spend_idr) {
            return ['code' => null, 'discount' => 0, 'shippingDiscount' => 0, 'label' => null];
        }
        if ($v->discount_type === 'shipping') {
            $shipDisc = min($shippingFee, (int) $v->discount_value);
            return ['code' => $v->code, 'discount' => 0, 'shippingDiscount' => $shipDisc, 'label' => $v->title];
        }
        if ($v->discount_type === 'percent') {
            $disc = (int) min((int) $v->max_discount_idr, round($subtotal * ((int) $v->discount_value / 100)));
            return ['code' => $v->code, 'discount' => $disc, 'shippingDiscount' => 0, 'label' => $v->title];
        }
        return ['code' => $v->code, 'discount' => min($subtotal, (int) $v->discount_value), 'shippingDiscount' => 0, 'label' => $v->title];
    }

    public function overview(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $isAdmin = $user->canManageHumhub();

        $myVendor = DB::table('hh_vendors')->where('user_id', $user->id)->first();
        $vendors = DB::table('hh_vendors')->orderByDesc('is_official')->orderByDesc('rating')->get()->map(function ($v) use ($user) {
            $pCount = DB::table('hh_economy_items')->where('vendor_id', $v->id)->where('is_active', true)->count();
            $totalSold = (int) DB::table('hh_economy_items')->where('vendor_id', $v->id)->sum('sold_count');
            return [
                'id' => $v->id,
                'user_id' => $v->user_id,
                'store_code' => $v->store_code,
                'store_name' => $v->store_name,
                'vendor_type' => $v->vendor_type,
                'city' => $v->city,
                'hub_code' => $v->hub_code,
                'logo_emoji' => $v->logo_emoji,
                'description' => $v->description,
                'rating' => (float) $v->rating,
                'reviews_count' => (int) $v->reviews_count,
                'response_time_label' => $v->response_time_label,
                'verified' => (bool) $v->verified,
                'is_official' => (bool) $v->is_official,
                'is_active' => (bool) $v->is_active,
                'products_count' => $pCount,
                'total_sold' => $totalSold,
                'is_mine' => (int) $v->user_id === (int) $user->id,
            ];
        })->values();

        $vendorMap = $vendors->keyBy('id');
        $reviews = DB::table('hh_product_reviews')->orderByDesc('id')->get()->groupBy('product_id');

        $products = DB::table('hh_economy_items')
            ->orderByDesc('is_flash_deal')
            ->orderByDesc('sold_count')
            ->get()
            ->filter(function ($p) use ($user, $myVendor, $isAdmin) {
                if ($p->is_active) return true;
                if ($isAdmin) return true;
                if ($myVendor && (int) $p->vendor_id === (int) $myVendor->id) return true;
                return (int) $p->created_by === (int) $user->id;
            })
            ->map(function ($p) use ($vendorMap, $reviews) {
                $v = $p->vendor_id ? $vendorMap->get($p->vendor_id) : null;
                $revs = ($reviews->get($p->id) ?? collect())->take(5)->map(fn ($r) => [
                    'id' => $r->id,
                    'reviewer_name' => $r->reviewer_name,
                    'rating' => (int) $r->rating,
                    'comment' => $r->comment,
                    'time' => date('d M Y', strtotime($r->created_at)),
                ])->values();
                return [
                    'id' => $p->id,
                    'code' => $p->code,
                    'vendor_id' => $p->vendor_id,
                    'vendor_name' => $v['store_name'] ?? $p->vendor_name,
                    'vendor_city' => $v['city'] ?? 'Jakarta',
                    'vendor_hub' => $v['hub_code'] ?? 'JKT',
                    'vendor_official' => $v['is_official'] ?? false,
                    'vendor_verified' => (bool) ($v['verified'] ?? $p->vendor_verified),
                    'vendor_emoji' => $v['logo_emoji'] ?? '🏪',
                    'unit_code' => $p->unit_code,
                    'item_type' => $p->item_type,
                    'icon' => $p->icon,
                    'name' => $p->name,
                    'price_idr' => (int) $p->price_idr,
                    'original_price_idr' => $p->original_price_idr ? (int) $p->original_price_idr : null,
                    'weight_kg' => (int) $p->weight_kg,
                    'min_order' => (int) ($p->min_order ?? 1),
                    'per_unit' => $p->per_unit,
                    'lead_time' => $p->lead_time,
                    'description' => $p->description,
                    'stock' => (int) ($p->stock ?? 0),
                    'sold_count' => (int) ($p->sold_count ?? 0),
                    'rating' => (float) ($p->rating ?? 4.85),
                    'reviews_count' => (int) ($p->reviews_count ?? 0),
                    'is_flash_deal' => (bool) ($p->is_flash_deal ?? false),
                    'is_active' => (bool) ($p->is_active ?? true),
                    'badge_tag' => $p->badge_tag,
                    'created_by' => $p->created_by,
                    'reviews' => $revs,
                ];
            })->values();

        $prodMap = $products->keyBy('id');
        $cart = DB::table('hh_cart_items')->where('user_id', $user->id)->orderByDesc('id')->get()->map(function ($ci) use ($prodMap) {
            $p = $prodMap->get($ci->product_id);
            if (! $p) return null;
            return [
                'id' => $ci->id,
                'product_id' => $ci->product_id,
                'qty' => (int) $ci->qty,
                'selected' => (bool) $ci->selected,
                'note' => $ci->note,
                'product' => $p,
            ];
        })->filter()->values();

        $vouchers = DB::table('hh_vouchers')->where('is_active', true)->orderBy('min_spend_idr')->get()->map(fn ($v) => [
            'id' => $v->id,
            'code' => $v->code,
            'title' => $v->title,
            'discount_type' => $v->discount_type,
            'discount_value' => (int) $v->discount_value,
            'min_spend_idr' => (int) $v->min_spend_idr,
            'max_discount_idr' => (int) $v->max_discount_idr,
        ])->values();

        $orderItemsAll = DB::table('hh_order_items')->orderByDesc('id')->get()->groupBy('order_id');
        $orders = DB::table('hh_orders')
            ->when(! $isAdmin, fn ($q) => $q->where('buyer_id', $user->id))
            ->orderByDesc('id')
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'order_code' => $o->order_code,
                'segment' => $o->segment,
                'promo_code' => $o->promo_code,
                'subtotal_idr' => (int) $o->subtotal_idr,
                'discount_idr' => (int) $o->discount_idr,
                'shipping_fee_idr' => (int) $o->shipping_fee_idr,
                'total_idr' => (int) $o->total_idr,
                'payment_method' => $o->payment_method,
                'origin_hub' => $o->origin_hub,
                'destination_hub' => $o->destination_hub,
                'destination_address' => $o->destination_address,
                'courier_fleet' => $o->courier_fleet,
                'distance_km' => (float) $o->distance_km,
                'eta_label' => $o->eta_label,
                'status' => $o->status,
                'driver_name' => $o->driver_name,
                'driver_plate' => $o->driver_plate,
                'notes' => $o->notes,
                'created_at' => date('d M Y • H:i', strtotime($o->created_at)),
                'items' => ($orderItemsAll->get($o->id) ?? collect())->values(),
            ])->values();

        $sellerItemsQuery = DB::table('hh_order_items as oi')
            ->join('hh_orders as o', 'o.id', '=', 'oi.order_id')
            ->select('oi.*', 'o.order_code', 'o.destination_hub', 'o.destination_address', 'o.courier_fleet', 'o.status as order_status', 'o.created_at as order_date')
            ->orderByDesc('oi.id');
        if ($myVendor && ! $isAdmin) {
            $sellerItemsQuery->where('oi.vendor_id', $myVendor->id);
        } elseif (! $isAdmin) {
            $sellerItemsQuery->whereRaw('1 = 0');
        }
        $sellerOrders = $sellerItemsQuery->get()->map(fn ($r) => [
            'id' => $r->id,
            'order_id' => $r->order_id,
            'order_code' => $r->order_code,
            'product_name' => $r->product_name,
            'vendor_name' => $r->vendor_name,
            'icon' => $r->icon,
            'qty' => (int) $r->qty,
            'unit_price_idr' => (int) $r->unit_price_idr,
            'line_total_idr' => (int) $r->line_total_idr,
            'destination_hub' => $r->destination_hub,
            'courier_fleet' => $r->courier_fleet,
            'seller_status' => $r->seller_status,
            'order_status' => $r->order_status,
            'date' => date('d M Y • H:i', strtotime($r->order_date)),
        ])->values();

        $shipments = DB::table('hh_shipments')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'tracking_code' => $s->tracking_code,
                'order_id' => $s->order_id,
                'service_type' => $s->service_type,
                'fleet_code' => $s->fleet_code,
                'pickup_hub' => $s->pickup_hub,
                'pickup_address' => $s->pickup_address,
                'dropoff_hub' => $s->dropoff_hub,
                'dropoff_address' => $s->dropoff_address,
                'cargo_desc' => $s->cargo_desc,
                'weight_kg' => (int) $s->weight_kg,
                'distance_km' => (float) $s->distance_km,
                'price_idr' => (int) $s->price_idr,
                'eta_label' => $s->eta_label,
                'priority' => $s->priority,
                'driver_name' => $s->driver_name,
                'driver_vehicle' => $s->driver_vehicle,
                'driver_plate' => $s->driver_plate,
                'driver_rating' => (float) $s->driver_rating,
                'status' => $s->status,
                'progress_pct' => (int) $s->progress_pct,
                'created_at' => date('d M Y • H:i', strtotime($s->created_at)),
            ])->values();

        $hubs = DB::table('hub_nodes')->orderBy('tier')->orderBy('name')->get(['code', 'name', 'tier_label'])->values();

        return response()->json([
            'myVendor' => $myVendor,
            'canManageAllVendors' => $isAdmin,
            'canSellVendor' => $user->canSellVendor(),
            'userRole' => $user->role,
            'vendors' => $vendors,
            'products' => $products,
            'cart' => $cart,
            'vouchers' => $vouchers,
            'orders' => $orders,
            'sellerOrders' => $sellerOrders,
            'shipments' => $shipments,
            'fleets' => self::fleetCatalog(),
            'hubs' => $hubs,
        ]);
    }

    /* ============ CART & CHECKOUT ============ */
    public function addToCart(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $data = $request->validate([
            'product_id' => 'required|integer|exists:hh_economy_items,id',
            'qty' => 'nullable|integer|min:1|max:999',
        ]);
        $product = DB::table('hh_economy_items')->where('id', $data['product_id'])->first();
        if (! $product || ! $product->is_active) {
            return response()->json(['message' => 'Produk tidak tersedia.'], 422);
        }
        $qty = (int) ($data['qty'] ?? 1);
        $existing = DB::table('hh_cart_items')->where('user_id', $user->id)->where('product_id', $product->id)->first();
        if ($existing) {
            $newQty = min(max(1, (int) $product->stock), (int) $existing->qty + $qty);
            DB::table('hh_cart_items')->where('id', $existing->id)->update(['qty' => $newQty, 'selected' => true, 'updated_at' => now()]);
        } else {
            DB::table('hh_cart_items')->insert([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'qty' => min(max(1, (int) $product->stock), $qty),
                'selected' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return response()->json(['ok' => true]);
    }

    public function updateCartItem(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $ci = DB::table('hh_cart_items')->where('id', $id)->where('user_id', $user->id)->first();
        if (! $ci) {
            return response()->json(['message' => 'Item keranjang tidak ditemukan.'], 404);
        }
        $data = $request->validate([
            'qty' => 'nullable|integer|min:1|max:999',
            'selected' => 'nullable|boolean',
        ]);
        $update = ['updated_at' => now()];
        if (isset($data['qty'])) {
            $prod = DB::table('hh_economy_items')->where('id', $ci->product_id)->first();
            $update['qty'] = min(max(1, (int) ($prod?->stock ?? 999)), (int) $data['qty']);
        }
        if (array_key_exists('selected', $data)) {
            $update['selected'] = (bool) $data['selected'];
        }
        DB::table('hh_cart_items')->where('id', $id)->update($update);
        return response()->json(['ok' => true]);
    }

    public function removeCartItem(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        DB::table('hh_cart_items')->where('id', $id)->where('user_id', $user->id)->delete();
        return response()->json(['ok' => true]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $data = $request->validate([
            'segment' => 'required|in:P,N,I',
            'promo_code' => 'nullable|string|max:32',
            'payment_method' => 'required|string|max:64',
            'origin_hub' => 'required|string|max:64',
            'destination_hub' => 'required|string|max:64',
            'destination_address' => 'required|string|max:255',
            'fleet_code' => 'required|in:motor,van,pickup,engkel,wingbox',
            'priority' => 'nullable|in:Reguler,Kilat Siaga,Darurat ER',
            'notes' => 'nullable|string|max:500',
        ]);

        $cartItems = DB::table('hh_cart_items')->where('user_id', $user->id)->where('selected', true)->get();
        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Pilih minimal 1 barang di keranjang untuk checkout.'], 422);
        }

        $discRate = $data['segment'] === 'I' ? 0.15 : ($data['segment'] === 'N' ? 0.10 : 0.0);
        $subtotal = 0;
        $totalWeight = 0;
        $lines = [];
        foreach ($cartItems as $ci) {
            $p = DB::table('hh_economy_items')->where('id', $ci->product_id)->first();
            if (! $p) continue;
            $qty = min((int) $ci->qty, max(1, (int) $p->stock));
            $unitPrice = (int) round($p->price_idr * (1 - $discRate));
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;
            $totalWeight += ((int) $p->weight_kg) * $qty;
            $lines[] = ['cart_id' => $ci->id, 'product' => $p, 'qty' => $qty, 'unit_price' => $unitPrice, 'line_total' => $lineTotal];
        }

        if (empty($lines)) {
            return response()->json(['message' => 'Keranjang tidak berisi produk aktif.'], 422);
        }

        $prio = $data['priority'] ?? 'Reguler';
        $shipEst = self::estimateShipping($data['fleet_code'], $data['origin_hub'], $data['destination_hub'], $prio);
        $promo = $this->calcDiscount($subtotal, $shipEst['price_idr'], $data['promo_code'] ?? null);
        $finalShipping = max(0, $shipEst['price_idr'] - $promo['shippingDiscount']);
        $total = max(0, $subtotal - $promo['discount'] + $finalShipping);
        $driver = $this->pickDriver($data['fleet_code']);

        $orderCode = 'HH-ORD-' . date('Ymd') . '-' . str_pad((string) (DB::table('hh_orders')->count() + 101), 3, '0', STR_PAD_LEFT);
        $orderId = DB::table('hh_orders')->insertGetId([
            'order_code' => $orderCode,
            'buyer_id' => $user->id,
            'segment' => $data['segment'],
            'promo_code' => $promo['code'],
            'subtotal_idr' => $subtotal,
            'discount_idr' => $promo['discount'] + $promo['shippingDiscount'],
            'shipping_fee_idr' => $finalShipping,
            'total_idr' => $total,
            'payment_method' => $data['payment_method'],
            'origin_hub' => $data['origin_hub'],
            'destination_hub' => $data['destination_hub'],
            'destination_address' => $data['destination_address'],
            'courier_fleet' => $shipEst['fleet']['label'],
            'distance_km' => $shipEst['distance_km'],
            'eta_label' => $shipEst['eta_label'],
            'status' => 'Dikemas Vendor',
            'driver_name' => $driver['name'],
            'driver_plate' => $driver['plate'],
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($lines as $ln) {
            $p = $ln['product'];
            DB::table('hh_order_items')->insert([
                'order_id' => $orderId,
                'product_id' => $p->id,
                'vendor_id' => $p->vendor_id,
                'product_name' => $p->name,
                'vendor_name' => $p->vendor_name,
                'icon' => $p->icon,
                'unit_price_idr' => $ln['unit_price'],
                'qty' => $ln['qty'],
                'weight_kg' => (int) $p->weight_kg * $ln['qty'],
                'line_total_idr' => $ln['line_total'],
                'seller_status' => 'Baru',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('hh_economy_items')->where('id', $p->id)->update([
                'stock' => max(0, (int) $p->stock - $ln['qty']),
                'sold_count' => (int) $p->sold_count + $ln['qty'],
                'updated_at' => now(),
            ]);
            DB::table('hh_cart_items')->where('id', $ln['cart_id'])->delete();
        }

        $trackCode = ($data['fleet_code'] === 'motor' ? 'GS' : 'LLM') . '-HH-' . (2700 + DB::table('hh_shipments')->count() + 1);
        DB::table('hh_shipments')->insert([
            'tracking_code' => $trackCode,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'service_type' => $shipEst['fleet']['label'],
            'fleet_code' => $data['fleet_code'],
            'pickup_hub' => $data['origin_hub'],
            'pickup_address' => "Gudang Vendor / Hub {$data['origin_hub']}",
            'dropoff_hub' => $data['destination_hub'],
            'dropoff_address' => $data['destination_address'],
            'cargo_desc' => count($lines) . " item pesanan {$orderCode} ({$totalWeight} kg)",
            'weight_kg' => max(1, $totalWeight),
            'distance_km' => $shipEst['distance_km'],
            'price_idr' => $finalShipping,
            'eta_label' => $shipEst['eta_label'],
            'priority' => $prio,
            'driver_name' => $driver['name'],
            'driver_vehicle' => $driver['vehicle'],
            'driver_plate' => $driver['plate'],
            'driver_rating' => $driver['rating'],
            'status' => 'Menuju Pickup',
            'progress_pct' => 25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        SparkNotification::create([
            'hub' => 'humhub',
            'title' => "Pesanan {$orderCode} Dibuat",
            'description' => "Armada {$shipEst['fleet']['label']} ({$trackCode}) ditugaskan menuju {$data['destination_hub']}.",
            'is_read' => false,
        ]);
        AuditLog::record($user, 'HumHub', "Checkout {$orderCode} (Rp " . number_format($total, 0, ',', '.') . ") dengan kurir {$shipEst['fleet']['label']} ({$trackCode}).");

        return response()->json([
            'ok' => true,
            'order_code' => $orderCode,
            'tracking_code' => $trackCode,
            'total_idr' => $total,
        ], 201);
    }

    public function updateOrderStatus(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $order = DB::table('hh_orders')->where('id', $id)->first();
        if (! $order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }
        if ((int) $order->buyer_id !== (int) $user->id && ! $user->canManageHumhub()) {
            return response()->json(['message' => 'Tidak memiliki akses ke pesanan ini.'], 403);
        }
        $status = $request->validate(['status' => 'required|in:Selesai,Dibatalkan,Dalam Pengiriman,Tiba di Posko'])['status'];
        DB::table('hh_orders')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        if ($status === 'Selesai') {
            DB::table('hh_shipments')->where('order_id', $id)->update(['status' => 'Selesai', 'progress_pct' => 100, 'updated_at' => now()]);
            DB::table('hh_order_items')->where('order_id', $id)->update(['seller_status' => 'Terkirim', 'updated_at' => now()]);
        }
        AuditLog::record($user, 'HumHub', "Status pesanan {$order->order_code} diperbarui menjadi {$status}.");
        return response()->json(['ok' => true]);
    }

    public function storeReview(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $prod = DB::table('hh_economy_items')->where('id', $id)->first();
        if (! $prod) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:500',
        ]);
        DB::table('hh_product_reviews')->insert([
            'product_id' => $id,
            'user_id' => $user->id,
            'reviewer_name' => $user->name,
            'rating' => $data['rating'],
            'comment' => $data['comment'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $avg = (float) DB::table('hh_product_reviews')->where('product_id', $id)->avg('rating');
        $cnt = (int) DB::table('hh_product_reviews')->where('product_id', $id)->count();
        DB::table('hh_economy_items')->where('id', $id)->update([
            'rating' => round($avg, 2),
            'reviews_count' => $cnt,
            'updated_at' => now(),
        ]);
        return response()->json(['ok' => true], 201);
    }

    /* ============ GOJEK / LALAMOVE LOGISTICS ============ */
    public function createShipment(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $data = $request->validate([
            'fleet_code' => 'required|in:motor,van,pickup,engkel,wingbox',
            'pickup_hub' => 'required|string|max:64',
            'pickup_address' => 'required|string|max:255',
            'dropoff_hub' => 'required|string|max:64',
            'dropoff_address' => 'required|string|max:255',
            'cargo_desc' => 'required|string|max:255',
            'weight_kg' => 'required|integer|min:1|max:10000',
            'priority' => 'required|in:Reguler,Kilat Siaga,Darurat ER',
        ]);
        $est = self::estimateShipping($data['fleet_code'], $data['pickup_hub'], $data['dropoff_hub'], $data['priority']);
        $driver = $this->pickDriver($data['fleet_code']);
        $code = ($data['fleet_code'] === 'motor' ? 'GS' : 'LLM') . '-HH-' . (2700 + DB::table('hh_shipments')->count() + 1);

        DB::table('hh_shipments')->insert([
            'tracking_code' => $code,
            'user_id' => $user->id,
            'order_id' => null,
            'service_type' => $est['fleet']['label'],
            'fleet_code' => $data['fleet_code'],
            'pickup_hub' => $data['pickup_hub'],
            'pickup_address' => $data['pickup_address'],
            'dropoff_hub' => $data['dropoff_hub'],
            'dropoff_address' => $data['dropoff_address'],
            'cargo_desc' => $data['cargo_desc'],
            'weight_kg' => $data['weight_kg'],
            'distance_km' => $est['distance_km'],
            'price_idr' => $est['price_idr'],
            'eta_label' => $est['eta_label'],
            'priority' => $data['priority'],
            'driver_name' => $driver['name'],
            'driver_vehicle' => $driver['vehicle'],
            'driver_plate' => $driver['plate'],
            'driver_rating' => $driver['rating'],
            'status' => 'Mencari Driver',
            'progress_pct' => 12,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLog::record($user, 'HumHub', "Memesan pengiriman {$est['fleet']['label']} ({$code}): {$data['pickup_hub']} → {$data['dropoff_hub']}.");
        return response()->json(['ok' => true, 'tracking_code' => $code, 'price_idr' => $est['price_idr']], 201);
    }

    public function advanceShipment(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $s = DB::table('hh_shipments')->where('id', $id)->first();
        if (! $s) {
            return response()->json(['message' => 'Pengiriman tidak ditemukan.'], 404);
        }
        $steps = [
            ['Mencari Driver', 12],
            ['Menuju Pickup', 28],
            ['Barang Diambil', 50],
            ['Dalam Perjalanan', 74],
            ['Tiba di Tujuan', 92],
            ['Selesai', 100],
        ];
        $curIdx = 0;
        foreach ($steps as $i => [$label]) {
            if ($label === $s->status) {
                $curIdx = $i;
                break;
            }
        }
        $nextIdx = min(count($steps) - 1, $curIdx + 1);
        [$nextStatus, $nextPct] = $steps[$nextIdx];
        DB::table('hh_shipments')->where('id', $id)->update([
            'status' => $nextStatus,
            'progress_pct' => $nextPct,
            'eta_label' => $nextStatus === 'Selesai' || $nextStatus === 'Tiba di Tujuan' ? 'Sudah tiba' : $s->eta_label,
            'updated_at' => now(),
        ]);
        if ($s->order_id) {
            $ordStatus = match ($nextStatus) {
                'Dalam Perjalanan' => 'Dalam Pengiriman',
                'Tiba di Tujuan' => 'Tiba di Posko',
                'Selesai' => 'Selesai',
                default => 'Kurir Ditugaskan',
            };
            DB::table('hh_orders')->where('id', $s->order_id)->update(['status' => $ordStatus, 'updated_at' => now()]);
        }
        AuditLog::record($user, 'HumHub', "Tracking kurir {$s->tracking_code}: {$nextStatus}.");
        return response()->json(['ok' => true, 'status' => $nextStatus, 'progress_pct' => $nextPct]);
    }

    /* ============ SUPPLIER & VENDOR SELLER PORTAL ============ */
    public function registerVendor(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canSellVendor()) {
            return response()->json(['message' => 'Fitur pendaftaran toko hanya untuk akun Mitra/Vendor, Staf, atau Admin.'], 403);
        }
        $data = $request->validate([
            'store_name' => 'required|string|max:120',
            'vendor_type' => 'required|string|max:64',
            'city' => 'required|string|max:100',
            'hub_code' => 'required|string|max:16',
            'logo_emoji' => 'nullable|string|max:16',
            'description' => 'nullable|string|max:500',
        ]);

        $existing = DB::table('hh_vendors')->where('user_id', $user->id)->first();
        if ($existing) {
            DB::table('hh_vendors')->where('id', $existing->id)->update([
                'store_name' => $data['store_name'],
                'vendor_type' => $data['vendor_type'],
                'city' => $data['city'],
                'hub_code' => $data['hub_code'],
                'logo_emoji' => ($data['logo_emoji'] ?? null) ?: $existing->logo_emoji,
                'description' => $data['description'] ?? $existing->description,
                'updated_at' => now(),
            ]);
            // Keep store name synced on products
            DB::table('hh_economy_items')->where('vendor_id', $existing->id)->update(['vendor_name' => $data['store_name']]);
            AuditLog::record($user, 'HumHub', "Memperbarui profil toko vendor: {$data['store_name']}.");
            return response()->json(['ok' => true, 'vendor_id' => $existing->id]);
        }

        $code = 'VND-' . str_pad((string) (DB::table('hh_vendors')->count() + 1), 3, '0', STR_PAD_LEFT);
        $slug = Str::slug($data['store_name']) . '-' . rand(10, 99);
        $vid = DB::table('hh_vendors')->insertGetId([
            'user_id' => $user->id,
            'store_code' => $code,
            'store_name' => $data['store_name'],
            'slug' => $slug,
            'vendor_type' => $data['vendor_type'],
            'city' => $data['city'],
            'hub_code' => $data['hub_code'],
            'logo_emoji' => ($data['logo_emoji'] ?? null) ?: '🏪',
            'description' => ($data['description'] ?? null) ?: 'Supplier / vendor resmi perlengkapan dan kit kemanusiaan di HumHub.',
            'rating' => 5.00,
            'reviews_count' => 0,
            'response_time_label' => '± 10 menit',
            'verified' => true,
            'is_official' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLog::record($user, 'HumHub', "Mendaftarkan toko supplier/vendor baru: {$data['store_name']} ({$code}).");
        return response()->json(['ok' => true, 'vendor_id' => $vid, 'store_code' => $code], 201);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canSellVendor()) {
            return response()->json(['message' => 'Fitur penjualan barang/kit hanya untuk akun Mitra/Vendor, Staf, atau Admin.'], 403);
        }
        $data = $request->validate([
            'vendor_id' => 'nullable|integer|exists:hh_vendors,id',
            'name' => 'required|string|max:160',
            'unit_code' => 'required|string|max:16',
            'item_type' => 'required|in:P,J,L',
            'icon' => 'nullable|string|max:16',
            'price_idr' => 'required|integer|min:1000',
            'original_price_idr' => 'nullable|integer|min:0',
            'stock' => 'required|integer|min:0',
            'weight_kg' => 'required|integer|min:0',
            'per_unit' => 'required|string|max:64',
            'lead_time' => 'required|string|max:64',
            'badge_tag' => 'nullable|string|max:48',
            'is_flash_deal' => 'nullable|boolean',
            'description' => 'required|string|max:1000',
        ]);

        $vendor = null;
        if (! empty($data['vendor_id']) && $user->canManageHumhub()) {
            $vendor = DB::table('hh_vendors')->where('id', $data['vendor_id'])->first();
        }
        if (! $vendor) {
            $vendor = DB::table('hh_vendors')->where('user_id', $user->id)->first();
        }
        if (! $vendor) {
            return response()->json(['message' => 'Silakan daftarkan profil Toko / Vendor Anda terlebih dahulu sebelum menjual barang atau kit.'], 422);
        }

        $code = 'P' . strtoupper(Str::random(5));
        $pid = DB::table('hh_economy_items')->insertGetId([
            'vendor_id' => $vendor->id,
            'code' => $code,
            'unit_code' => strtoupper($data['unit_code']),
            'item_type' => $data['item_type'],
            'icon' => ($data['icon'] ?? null) ?: '📦',
            'name' => $data['name'],
            'price_idr' => $data['price_idr'],
            'original_price_idr' => ! empty($data['original_price_idr']) ? $data['original_price_idr'] : null,
            'stock' => $data['stock'],
            'sold_count' => 0,
            'rating' => 5.00,
            'reviews_count' => 0,
            'weight_kg' => $data['weight_kg'],
            'min_order' => 1,
            'per_unit' => $data['per_unit'],
            'segments' => 'NIP',
            'lead_time' => $data['lead_time'],
            'vendor_name' => $vendor->store_name,
            'vendor_verified' => (bool) $vendor->verified,
            'is_flash_deal' => (bool) ($data['is_flash_deal'] ?? false),
            'is_active' => true,
            'badge_tag' => ($data['badge_tag'] ?? null) ?: 'Baru',
            'description' => $data['description'],
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLog::record($user, 'HumHub', "Vendor {$vendor->store_name} menambahkan produk/kit baru: {$data['name']}.");
        return response()->json(['ok' => true, 'id' => $pid, 'code' => $code], 201);
    }

    public function updateProduct(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $prod = DB::table('hh_economy_items')->where('id', $id)->first();
        if (! $prod) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }
        $myVendor = DB::table('hh_vendors')->where('user_id', $user->id)->first();
        $isOwner = ($myVendor && (int) $prod->vendor_id === (int) $myVendor->id) || (int) $prod->created_by === (int) $user->id;
        if (! $isOwner && ! $user->canManageHumhub()) {
            return response()->json(['message' => 'Anda hanya dapat mengubah produk milik toko Anda sendiri.'], 403);
        }

        $data = $request->validate([
            'name' => 'nullable|string|max:160',
            'price_idr' => 'nullable|integer|min:1000',
            'original_price_idr' => 'nullable|integer|min:0',
            'stock' => 'nullable|integer|min:0',
            'weight_kg' => 'nullable|integer|min:0',
            'per_unit' => 'nullable|string|max:64',
            'lead_time' => 'nullable|string|max:64',
            'is_flash_deal' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'badge_tag' => 'nullable|string|max:48',
            'description' => 'nullable|string|max:1000',
        ]);
        $update = array_merge($data, ['updated_at' => now()]);
        DB::table('hh_economy_items')->where('id', $id)->update($update);
        AuditLog::record($user, 'HumHub', "Memperbarui produk/kit: " . ($data['name'] ?? $prod->name) . ".");
        return response()->json(['ok' => true]);
    }

    public function deleteProduct(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $prod = DB::table('hh_economy_items')->where('id', $id)->first();
        if (! $prod) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }
        $myVendor = DB::table('hh_vendors')->where('user_id', $user->id)->first();
        $isOwner = ($myVendor && (int) $prod->vendor_id === (int) $myVendor->id) || (int) $prod->created_by === (int) $user->id;
        if (! $isOwner && ! $user->canManageHumhub()) {
            return response()->json(['message' => 'Tidak memiliki izin menghapus produk ini.'], 403);
        }
        DB::table('hh_economy_items')->where('id', $id)->delete();
        AuditLog::record($user, 'HumHub', "Menghapus produk/kit: {$prod->name}.");
        return response()->json(['ok' => true]);
    }

    public function updateSellerOrderItem(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $oi = DB::table('hh_order_items')->where('id', $id)->first();
        if (! $oi) {
            return response()->json(['message' => 'Item pesanan tidak ditemukan.'], 404);
        }
        $myVendor = DB::table('hh_vendors')->where('user_id', $user->id)->first();
        if (! $user->canManageHumhub() && (! $myVendor || (int) $oi->vendor_id !== (int) $myVendor->id)) {
            return response()->json(['message' => 'Tidak memiliki izin memperbarui item pesanan ini.'], 403);
        }
        $status = $request->validate(['seller_status' => 'required|in:Baru,Diproses,Siap Kirim,Terkirim'])['seller_status'];
        DB::table('hh_order_items')->where('id', $id)->update(['seller_status' => $status, 'updated_at' => now()]);
        if ($status === 'Siap Kirim') {
            DB::table('hh_orders')->where('id', $oi->order_id)->update(['status' => 'Kurir Ditugaskan', 'updated_at' => now()]);
            DB::table('hh_shipments')->where('order_id', $oi->order_id)->where('progress_pct', '<', 50)->update(['status' => 'Barang Diambil', 'progress_pct' => 50, 'updated_at' => now()]);
        } elseif ($status === 'Terkirim') {
            DB::table('hh_orders')->where('id', $oi->order_id)->update(['status' => 'Dalam Pengiriman', 'updated_at' => now()]);
            DB::table('hh_shipments')->where('order_id', $oi->order_id)->where('progress_pct', '<', 75)->update(['status' => 'Dalam Perjalanan', 'progress_pct' => 75, 'updated_at' => now()]);
        }
        AuditLog::record($user, 'HumHub', "Vendor memperbarui pesanan {$oi->product_name} → {$status}.");
        return response()->json(['ok' => true]);
    }
}
