<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\RajaOngkirClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Tampilkan halaman keranjang belanja
     */
    public function index(RajaOngkirClient $shippingClient): View
    {
        $user = auth()->user();
        $cartItems = $user->cartItems()
            ->with(['product.images', 'product.events', 'productVariant', 'user'])
            ->get();
        $this->applyPricingQuantity($cartItems);

        // Harga ditentukan per produk, berdasarkan akun dan jumlah seluruh variasinya.
        $publicSubtotal = (float) $cartItems->sum(fn (CartItem $item) => $item->subtotal);

        $hasPreOrder = $cartItems->contains(fn ($item) => $item->product && $item->product->type === Product::TYPE_PRE_ORDER);

        return view('cart.index', [
            'cartItems' => $cartItems,
            'publicSubtotal' => $publicSubtotal,
            'hasPreOrder' => $hasPreOrder,
            'shippingEnabled' => $shippingClient->isConfigured(),
            'couriers' => RajaOngkirClient::ALL_COURIERS,
        ]);
    }

    /**
     * Apply each product's total quantity across its selected cart variants.
     */
    private function applyPricingQuantity(Collection $cartItems): void
    {
        $quantitiesByProduct = $cartItems
            ->groupBy('product_id')
            ->map(fn (Collection $items): int => (int) $items->sum('quantity'));

        foreach ($cartItems as $cartItem) {
            $cartItem->setAttribute('pricing_quantity', $quantitiesByProduct[$cartItem->product_id] ?? $cartItem->quantity);
        }
    }

    /**
     * Halaman pengiriman & checkout untuk item keranjang yang dipilih.
     *
     * Item dipilih lewat query `items[]` dari halaman keranjang; bila tidak ada
     * (mis. akses langsung), seluruh isi keranjang dipakai.
     */
    public function checkoutForm(Request $request, RajaOngkirClient $shippingClient): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user?->hasAdminAccess()) {
            return redirect()->route('cart.admin-blocked');
        }

        $cartItems = $user->cartItems()
            ->with(['product.images', 'product.events', 'productVariant', 'user'])
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $selectedIds = collect($request->old('items', $request->query('items', [])))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $selectedItems = $selectedIds->isEmpty()
            ? $cartItems
            : $cartItems->whereIn('id', $selectedIds)->values();
        $this->applyPricingQuantity($selectedItems);

        if ($selectedItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Pilih minimal satu produk yang ingin di-checkout.');
        }

        $quantity = (int) $selectedItems->sum('quantity');
        $subtotal = (int) $selectedItems->sum(fn (CartItem $item) => $item->public_subtotal);
        $total = (int) $selectedItems->sum(fn (CartItem $item) => round($item->unit_price) * $item->quantity);
        $discountAmount = max($subtotal - $total, 0);

        $hasPreOrder = $selectedItems->contains(fn ($item) => $item->product && $item->product->type === Product::TYPE_PRE_ORDER);

        return view('cart.checkout', [
            'cartItems' => $selectedItems,
            'selectedItemIds' => $selectedItems->pluck('id')->all(),
            'user' => $user,
            'subtotal' => $subtotal,
            'quantity' => $quantity,
            'discountAmount' => $discountAmount,
            'total' => $total,
            'hasPreOrder' => $hasPreOrder,
            'shippingEnabled' => $shippingClient->isConfigured(),
            'couriers' => RajaOngkirClient::ALL_COURIERS,
            'dropshipFee' => Order::DROPSHIP_FEE,
        ]);
    }

    /**
     * Tambah produk ke keranjang.
     *
     * Request AJAX (dari halaman produk) dibalas JSON supaya pembeli tetap
     * berada di halaman produk dan bisa menambah varian lain tanpa berpindah.
     */
    public function add(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        // Cegah order produk Pre-Order yang sudah lewat batas tutup PO
        if ($product->type === Product::TYPE_PRE_ORDER) {
            if ($product->pre_order_close_at && now()->greaterThanOrEqualTo($product->pre_order_close_at)) {
                $message = 'Maaf, Pre-Order untuk produk "'.$product->name.'" sudah ditutup. Tidak dapat menambahkan ke keranjang.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $message,
                        'error' => true,
                    ], 422);
                }

                return redirect()->back()->with('error', $message);
            }
        }

        $validated = $request->validate([
            'product_variant_id' => ['nullable', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Cari apakah item dengan variasi sama sudah ada di keranjang
        $existing = CartItem::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('product_variant_id', $validated['product_variant_id'] ?? null)
            ->first();

        if ($existing) {
            $existing->increment('quantity', $validated['quantity']);
            if (! empty($validated['notes'])) {
                $existing->update(['notes' => $validated['notes']]);
            }
        } else {
            CartItem::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'product_variant_id' => $validated['product_variant_id'] ?? null,
                'quantity' => $validated['quantity'],
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        $message = 'Produk "'.$product->name.'" berhasil ditambahkan ke keranjang!';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart_count' => CartItem::where('user_id', $user->id)->count(),
            ]);
        }

        return redirect()->route('cart.index')->with('success', $message);
    }

    /**
     * Tambahkan pilihan produk sebagai item terpisah lalu langsung ke halaman pengiriman.
     */
    public function buyNow(Request $request, Product $product): RedirectResponse
    {
        $user = auth()->user();

        if ($user?->hasAdminAccess()) {
            return redirect()->route('cart.admin-blocked');
        }

        if (! $product->canBeOrdered()) {
            $message = $product->isPreOrderClosed()
                ? 'Maaf, Pre-Order untuk produk "'.$product->name.'" sudah ditutup.'
                : 'Produk ini sedang tidak tersedia untuk dipesan.';

            return redirect()->back()->with('error', $message);
        }

        $validated = $request->validate([
            'product_variant_id' => [
                'nullable',
                Rule::exists('product_variants', 'id')
                    ->where('product_id', $product->id)
                    ->where('is_active', true),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (ProductVariant::query()
            ->where('product_id', $product->id)
            ->active()
            ->exists() && empty($validated['product_variant_id'])) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'Pilih warna dan ukuran terlebih dahulu.',
            ]);
        }

        $cartItem = CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => $validated['product_variant_id'] ?? null,
            'quantity' => $validated['quantity'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('cart.checkout.form', [
            'items' => [$cartItem->id],
        ]);
    }

    /**
     * Update quantity keranjang
     */
    public function update(Request $request, CartItem $item): RedirectResponse|JsonResponse
    {
        // Pastikan hanya pemilik yang bisa mengubah
        if ($item->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $item->update(['quantity' => $validated['quantity']]);

        if ($request->expectsJson()) {
            $item->load(['product.events', 'productVariant', 'user']);
            $pricingQuantity = (int) $item->user->cartItems()
                ->where('product_id', $item->product_id)
                ->sum('quantity');
            $priceDetails = $item->product?->getPriceQuote($item->user, $item->productVariant, $pricingQuantity);
            $unitPrice = (float) ($priceDetails['unit_price'] ?? 0);

            return response()->json([
                'message' => 'Jumlah pesanan berhasil diperbarui.',
                'quantity' => $item->quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice * $item->quantity,
            ]);
        }

        return redirect()->route('cart.index')
            ->with('success', 'Jumlah pesanan berhasil diperbarui.');
    }

    /**
     * Hapus item dari keranjang
     */
    public function remove(CartItem $item): RedirectResponse
    {
        if ($item->user_id !== auth()->id()) {
            abort(403);
        }

        $item->delete();

        return redirect()->route('cart.index')
            ->with('success', 'Item berhasil dihapus dari keranjang.');
    }

    /**
     * Halaman error khusus: admin tidak boleh checkout
     */
    public function adminBlocked(): View
    {
        return view('cart.admin-blocked', [
            'user' => auth()->user(),
        ]);
    }

    /**
     * Checkout keranjang -> Buat Order -> Redirect ke WhatsApp Admin
     */
    public function checkout(Request $request, RajaOngkirClient $shippingClient): RedirectResponse
    {
        $user = auth()->user();

        // Admin tidak boleh checkout: arahkan ke halaman error khusus
        if ($user?->hasAdminAccess()) {
            return redirect()->route('cart.admin-blocked');
        }

        $cartItems = $user->cartItems()
            ->with(['product', 'product.events', 'productVariant', 'user'])
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        // Cegah checkout produk Pre-Order yang sudah lewat batas tutup PO
        foreach ($cartItems as $cartItem) {
            $product = $cartItem->product;
            if ($product && $product->type === Product::TYPE_PRE_ORDER) {
                if ($product->pre_order_close_at && now()->greaterThanOrEqualTo($product->pre_order_close_at)) {
                    return redirect()->route('cart.index')
                        ->with('error', 'Pre-Order untuk produk "'.$product->name.'" sudah ditutup. Silakan hapus produk tersebut dari keranjang untuk melanjutkan checkout.');
                }
            }
        }

        $isSplitShipment = $request->boolean('split_shipments');
        $isDropship = $request->boolean('is_dropship');
        $shippingEnabled = $shippingClient->isConfigured();
        $selectedCourier = $request->input('courier');
        $requiresApiLocation = $shippingEnabled
            && is_string($selectedCourier)
            && array_key_exists($selectedCourier, RajaOngkirClient::COURIERS);

        $rules = [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'order_notes' => ['nullable', 'string', 'max:1000'],
            // Ekspedisi wajib dipilih sebelum pesanan dikonfirmasi ke admin.
            'courier' => ['required', Rule::in(array_keys(RajaOngkirClient::ALL_COURIERS))],
            'courier_service' => ['nullable', 'string', 'max:60'],
            'shipping_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'destination_label' => ['nullable', 'string', 'max:255'],
            // Opsi kirim atas nama dropshipper beserta identitas pengirimnya.
            'is_dropship' => ['nullable', 'boolean'],
            'dropshipper_name' => [Rule::requiredIf($isDropship), 'nullable', 'string', 'max:255'],
            'dropshipper_phone' => [Rule::requiredIf($isDropship), 'nullable', 'string', 'max:20'],
            // Hanya item keranjang yang dicentang pembeli yang diproses.
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', 'min:1'],
        ];

        if ($isSplitShipment) {
            $rules['customer_address'] = ['nullable', 'string'];
            $rules['destinations'] = ['required', 'array', 'min:2'];
            $rules['destinations.*.recipient_name'] = ['required', 'string', 'max:255'];
            $rules['destinations.*.phone'] = ['nullable', 'string', 'max:20'];
            $rules['destinations.*.address'] = ['required', 'string'];
            $rules['destinations.*.quantities'] = ['required', 'array'];
            $rules['destinations.*.district_id'] = [Rule::requiredIf($requiresApiLocation), 'nullable', 'integer', 'min:1'];
            $rules['destinations.*.subdistrict_id'] = ['nullable', 'integer', 'min:1'];
            $rules['destinations.*.destination_label'] = ['nullable', 'string', 'max:255'];
            $rules['destinations.*.shipping_cost'] = ['nullable', 'integer', 'min:0', 'max:10000000'];
        } else {
            $rules['customer_address'] = ['required', 'string'];
            $rules['district_id'] = [Rule::requiredIf($requiresApiLocation), 'nullable', 'integer', 'min:1'];
            $rules['subdistrict_id'] = ['nullable', 'integer', 'min:1'];
        }

        $dropshipFee = $isDropship ? Order::DROPSHIP_FEE : 0;

        $validated = $request->validate($rules, [
            'customer_address.required' => 'Alamat pengiriman wajib diisi.',
            'destinations.required' => 'Tambahkan minimal 2 alamat tujuan pengiriman.',
            'destinations.min' => 'Pembagian pengiriman butuh minimal 2 alamat tujuan. Matikan opsi "kirim ke beberapa alamat" bila hanya ada 1 tujuan.',
            'destinations.*.recipient_name.required' => 'Nama penerima pada tiap alamat wajib diisi.',
            'destinations.*.address.required' => 'Alamat pada tiap tujuan pengiriman wajib diisi.',
            'courier.required' => 'Pilih ekspedisi pengiriman terlebih dahulu.',
            'courier.in' => 'Ekspedisi yang dipilih tidak valid.',
            'district_id.required' => 'Pilih Provinsi, Kota/Kabupaten, dan Kecamatan tujuan pengiriman.',
            'destinations.*.district_id.required' => 'Pilih Provinsi, Kota/Kabupaten, dan Kecamatan pada setiap alamat tujuan.',
            'dropshipper_name.required' => 'Nama dropshipper wajib diisi bila memilih kirim sebagai dropshipper.',
            'dropshipper_phone.required' => 'Nomor HP dropshipper wajib diisi bila memilih kirim sebagai dropshipper.',
        ]);

        // Batasi pesanan hanya pada item yang dipilih dari halaman keranjang.
        $selectedIds = collect($validated['items'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($selectedIds->isNotEmpty()) {
            $cartItems = $cartItems->whereIn('id', $selectedIds)->values();
            $this->applyPricingQuantity($cartItems);

            if ($cartItems->isEmpty()) {
                return redirect()->route('cart.index')
                    ->with('error', 'Produk yang dipilih sudah tidak ada di keranjang. Silakan pilih ulang.');
            }
        }

        /** @var array<int, array{recipient_name: string, phone: ?string, address: string, district_id: ?int, subdistrict_id: ?int, shipping_cost: int, quantities: array<int, int>}> $destinations */
        $destinations = $isSplitShipment
            ? $this->resolveSplitDestinations($validated['destinations'], $cartItems)
            : [];

        // Cek apakah ada produk pre-order
        $hasPreOrder = $cartItems->contains(fn ($item) => $item->product && $item->product->type === Product::TYPE_PRE_ORDER);
        $orderType = $hasPreOrder ? Order::TYPE_PRE_ORDER : Order::TYPE_READY_STOCK;
        $this->applyPricingQuantity($cartItems);

        // Pastikan stok ready stock mencukupi sebelum pesanan dibuat
        $insufficientItem = $this->findInsufficientStockItem($cartItems);

        if ($insufficientItem !== null) {
            return redirect()->route('cart.index')
                ->with('error', 'Stok "'.$insufficientItem->product->name.'" ('.$insufficientItem->productVariant->variant_label.') hanya tersisa '.$insufficientItem->productVariant->stock.' pcs. Silakan kurangi jumlah pesanan Anda.');
        }

        // Harga ditentukan dari total kuantitas produk yang dipilih, termasuk variasinya.
        $subtotal = 0;
        $total = 0;
        $pricedItems = [];

        foreach ($cartItems as $item) {
            $priceDetails = $item->price_details;
            $unitPrice = (int) round($priceDetails['unit_price']);
            $lineSubtotal = $unitPrice * $item->quantity;

            $subtotal += $item->public_subtotal;
            $total += $lineSubtotal;
            $pricedItems[$item->id] = [
                'unit_price' => $unitPrice,
                'reference_price' => $priceDetails['reference_price'],
                'price_tier' => $priceDetails['price_tier'],
                'subtotal' => $lineSubtotal,
            ];
        }

        $discountAmount = max($subtotal - $total, 0);

        // Alamat final menyertakan pilihan kecamatan/kota bila dropdown lokasi aktif.
        $customerAddress = $destinations !== []
            ? $destinations[0]['address']
            : $this->appendLocationLabel($validated['customer_address'], $validated['destination_label'] ?? null);

        // Estimasi ongkir diambil dari pilihan tunggal, atau dijumlahkan dari
        // estimasi tiap alamat tujuan saat pesanan dibagi.
        $shippingCost = $destinations !== []
            ? array_sum(array_column($destinations, 'shipping_cost'))
            : (int) ($validated['shipping_cost'] ?? 0);

        $districtId = isset($validated['district_id']) ? (int) $validated['district_id'] : null;
        $subdistrictId = isset($validated['subdistrict_id']) ? (int) $validated['subdistrict_id'] : null;

        $order = DB::transaction(function () use ($user, $validated, $orderType, $subtotal, $discountAmount, $total, $cartItems, $pricedItems, $destinations, $customerAddress, $shippingCost, $districtId, $subdistrictId, $isDropship, $dropshipFee) {
            $order = Order::create([
                'is_dropship' => $isDropship,
                'dropshipper_name' => $isDropship ? $validated['dropshipper_name'] ?? null : null,
                'dropshipper_phone' => $isDropship ? $validated['dropshipper_phone'] ?? null : null,
                'dropship_fee' => $dropshipFee,
                'order_number' => Order::generateOrderNumber(),
                'user_id' => $user->id,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $customerAddress,
                'user_role' => $user->role,
                'type' => $orderType,
                'status' => Order::STATUS_PENDING,
                'subtotal' => $subtotal,
                'discount_percentage' => 0,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'dp_amount' => 0,
                'remaining_amount' => $total,
                'courier' => $validated['courier'],
                'courier_service' => $validated['courier_service'] ?? null,
                'shipping_cost' => $shippingCost,
                'notes' => $validated['order_notes'] ?? null,
            ]);

            /** @var array<int, OrderItem> $orderItemsByCartItemId */
            $orderItemsByCartItemId = [];

            foreach ($cartItems as $cItem) {
                $variantLabel = $cItem->productVariant
                    ? ($cItem->productVariant->color.' - '.$cItem->productVariant->size)
                    : 'Standar';

                $orderItemsByCartItemId[$cItem->id] = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cItem->product_id,
                    'product_variant_id' => $cItem->product_variant_id,
                    'product_name' => $cItem->product?->name ?? 'Produk',
                    'variant_info' => $variantLabel,
                    'unit_price' => $pricedItems[$cItem->id]['unit_price'],
                    'original_unit_price' => $pricedItems[$cItem->id]['reference_price'],
                    'price_tier' => $pricedItems[$cItem->id]['price_tier'],
                    'minimum_dp_percentage' => $cItem->product?->type === Product::TYPE_PRE_ORDER
                        ? $cItem->product->minimum_dp_percentage
                        : null,
                    'quantity' => $cItem->quantity,
                    'subtotal' => $pricedItems[$cItem->id]['subtotal'],
                    'notes' => $cItem->notes,
                ]);
            }

            // Buat baris pengiriman: satu per alamat tujuan (atau satu saja bila tanpa pembagian).
            if ($destinations !== []) {
                foreach ($destinations as $destination) {
                    $shipment = $order->shipments()->create([
                        'recipient_name' => $destination['recipient_name'],
                        'phone' => $destination['phone'],
                        'full_address' => $destination['address'],
                        'shipping_cost' => $destination['shipping_cost'],
                        'destination_district_id' => $destination['district_id'],
                        'destination_subdistrict_id' => $destination['subdistrict_id'],
                    ]);

                    foreach ($destination['quantities'] as $cartItemId => $quantity) {
                        $orderItem = $orderItemsByCartItemId[$cartItemId] ?? null;

                        if ($orderItem === null) {
                            continue;
                        }

                        $shipment->items()->create([
                            'order_item_id' => $orderItem->id,
                            'quantity' => $quantity,
                        ]);
                    }
                }
            } else {
                $shipment = $order->shipments()->create([
                    'recipient_name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'],
                    'full_address' => $customerAddress,
                    'shipping_cost' => (int) ($validated['shipping_cost'] ?? 0),
                    'destination_district_id' => $districtId,
                    'destination_subdistrict_id' => $subdistrictId,
                ]);

                foreach ($orderItemsByCartItemId as $orderItem) {
                    $shipment->items()->create([
                        'order_item_id' => $orderItem->id,
                        'quantity' => $orderItem->quantity,
                    ]);
                }
            }

            // Potong stok variasi untuk item yang melacak stok
            $order->deductStock();

            // Kosongkan hanya item yang benar-benar dipesan.
            $user->cartItems()->whereIn('id', $cartItems->pluck('id'))->delete();

            return $order;
        });

        $order->load(['items', 'shipments.items.orderItem']);

        // Generate format WhatsApp URL
        $whatsappUrl = $this->buildWhatsAppUrl($order);

        return redirect()->away($whatsappUrl);
    }

    /**
     * Validasi pembagian kuantitas tiap produk ke setiap alamat tujuan.
     *
     * @param  array<int, array{recipient_name: string, phone?: ?string, address: string, district_id?: int|string|null, subdistrict_id?: int|string|null, shipping_cost?: int|string|null, quantities: array<int|string, int|string>}>  $rawDestinations
     * @return array<int, array{recipient_name: string, phone: ?string, address: string, district_id: ?int, subdistrict_id: ?int, shipping_cost: int, quantities: array<int, int>}>
     */
    private function resolveSplitDestinations(array $rawDestinations, Collection $cartItems): array
    {
        $destinations = [];

        foreach ($rawDestinations as $index => $destination) {
            $quantities = [];

            foreach ($cartItems as $cartItem) {
                $quantity = (int) ($destination['quantities'][$cartItem->id] ?? 0);

                if ($quantity < 0) {
                    throw ValidationException::withMessages([
                        "destinations.{$index}.quantities" => 'Jumlah per alamat tidak boleh kurang dari 0.',
                    ]);
                }

                if ($quantity > (int) $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        "destinations.{$index}.quantities" => 'Jumlah per alamat melebihi jumlah yang dipesan di keranjang.',
                    ]);
                }

                if ($quantity > 0) {
                    $quantities[$cartItem->id] = $quantity;
                }
            }

            if ($quantities === []) {
                throw ValidationException::withMessages([
                    "destinations.{$index}.quantities" => 'Setiap alamat tujuan harus menerima minimal 1 pcs produk.',
                ]);
            }

            $destinations[] = [
                'recipient_name' => $destination['recipient_name'],
                'phone' => $destination['phone'] ?? null,
                'address' => $this->appendLocationLabel($destination['address'], $destination['destination_label'] ?? null),
                'district_id' => isset($destination['district_id']) ? (int) $destination['district_id'] : null,
                'subdistrict_id' => isset($destination['subdistrict_id']) ? (int) $destination['subdistrict_id'] : null,
                'shipping_cost' => (int) ($destination['shipping_cost'] ?? 0),
                'quantities' => $quantities,
            ];
        }

        // Total pembagian tiap produk wajib sama persis dengan jumlah di keranjang.
        foreach ($cartItems as $cartItem) {
            $allocated = array_sum(array_map(
                fn (array $destination) => $destination['quantities'][$cartItem->id] ?? 0,
                $destinations,
            ));

            if ($allocated !== (int) $cartItem->quantity) {
                $productName = $cartItem->product?->name ?? 'Produk';

                throw ValidationException::withMessages([
                    'destinations' => "Total pembagian alamat untuk \"{$productName}\" harus tepat {$cartItem->quantity} pcs (saat ini {$allocated} pcs).",
                ]);
            }
        }

        return $destinations;
    }

    /**
     * Cari item ready stock yang jumlah pesanannya melebihi stok variasinya
     */
    private function findInsufficientStockItem(Collection $cartItems): ?CartItem
    {
        foreach ($cartItems as $item) {
            if ($item->productVariant === null || $item->product?->type !== Product::TYPE_READY_STOCK) {
                continue;
            }

            if ($item->productVariant->stock < $item->quantity) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Sambungkan label lokasi hasil dropdown (Kecamatan, Kota, Provinsi) ke
     * alamat bebas yang diketik pembeli, tanpa menduplikasinya.
     */
    private function appendLocationLabel(string $address, mixed $label): string
    {
        $label = is_string($label)
            ? Str::of($label)->stripTags()->squish()->value()
            : '';

        if ($label === '' || mb_stripos($address, $label) !== false) {
            return $address;
        }

        return trim(rtrim($address, ',').', '.$label);
    }

    /**
     * Nama ekspedisi siap tampil: "JNE - REG".
     */
    private function courierLabel(Order $order): string
    {
        if (empty($order->courier)) {
            return '-';
        }

        $label = RajaOngkirClient::ALL_COURIERS[$order->courier] ?? strtoupper($order->courier);

        return filled($order->courier_service) ? $label.' - '.$order->courier_service : $label;
    }

    /**
     * Format pesan WhatsApp sesuai sistem Ready Stock (konfirmasi & lunas) atau Pre-Order (konfirmasi & DP)
     */
    private function buildWhatsAppUrl(Order $order): string
    {
        $phone = Setting::getWhatsAppFormatted();
        $storeName = Setting::get('store_name', 'Maelani Collection');

        $lines = [];
        $lines[] = "✨ *PESANAN BARU - {$storeName}* ✨";
        $lines[] = 'No. Pesanan: *'.$order->order_number.'*';
        $lines[] = 'Tanggal: '.$order->created_at->format('d/m/Y H:i').' WIB';
        $lines[] = '';
        $lines[] = '👤 *Data Penerima:*';
        $lines[] = 'Nama: '.$order->customer_name;
        $lines[] = 'No. WhatsApp: '.$order->customer_phone;

        if ($order->shipments->count() > 1) {
            $lines[] = 'Tipe Akun: *'.ucfirst(str_replace('_', ' ', $order->user_role)).'*';
            $lines[] = '';
            $lines[] = '📦 *Pembagian Pengiriman ('.$order->shipments->count().' alamat):*';

            foreach ($order->shipments as $index => $shipment) {
                $lines[] = 'Tujuan '.($index + 1).': *'.$shipment->recipient_name.'*';
                $lines[] = '   • Alamat: '.$shipment->full_address;

                if (! empty($shipment->phone)) {
                    $lines[] = '   • No. HP: '.$shipment->phone;
                }

                foreach ($shipment->items as $shipmentItem) {
                    $lines[] = '   • '.($shipmentItem->orderItem?->product_name ?? 'Produk').' x'.$shipmentItem->quantity.' pcs';
                }
            }
        } else {
            $lines[] = 'Alamat Pengiriman: '.$order->customer_address;
            $lines[] = 'Tipe Akun: *'.ucfirst(str_replace('_', ' ', $order->user_role)).'*';
        }

        $lines[] = '';
        $lines[] = '🚚 *Pengiriman:*';
        $lines[] = 'Ekspedisi: '.$this->courierLabel($order);
        $lines[] = 'Estimasi Ongkir: '.($order->shipping_cost > 0
            ? 'Rp '.number_format((float) $order->shipping_cost, 0, ',', '.')
            : 'dihitung Admin saat konfirmasi');

        if ($order->is_dropship) {
            $lines[] = '';
            $lines[] = '🔄 *Dikirim sebagai Dropshipper:*';
            $lines[] = 'Nama Pengirim: '.($order->dropshipper_name ?: '-');
            $lines[] = 'No. HP Pengirim: '.($order->dropshipper_phone ?: '-');
            $lines[] = 'Catatan: paket atas nama dropshipper (tanpa logo/toko).';
        }

        $lines[] = '';
        $lines[] = '📦 *Daftar Produk Pesanan:*';

        foreach ($order->items as $i => $item) {
            $idx = $i + 1;
            $lines[] = "{$idx}. *{$item->product_name}*";
            $lines[] = '   • Variasi: '.($item->variant_info ?: 'Standar');
            $lines[] = "   • Qty: {$item->quantity} pcs x Rp ".number_format($item->unit_price, 0, ',', '.');
            $lines[] = '   • Subtotal: Rp '.number_format($item->subtotal, 0, ',', '.');
            if (! empty($item->notes)) {
                $lines[] = "   • Catatan Item: _{$item->notes}_";
            }
        }

        $lines[] = '';
        $lines[] = '💰 *Rincian Pembayaran:*';
        $lines[] = 'Subtotal Produk: Rp '.number_format((float) $order->subtotal, 0, ',', '.');
        if ($order->discount_amount > 0) {
            $lines[] = 'Penghematan harga produk: -Rp '.number_format((float) $order->discount_amount, 0, ',', '.');
        }
        $lines[] = 'Total Produk: Rp '.number_format((float) $order->total, 0, ',', '.');

        if ($order->dropship_fee > 0) {
            $lines[] = 'Biaya Layanan Dropship: Rp '.number_format((float) $order->dropship_fee, 0, ',', '.');
        }

        $estimasiTotal = (float) $order->total + (float) $order->shipping_cost + (float) $order->dropship_fee;

        if ($order->shipping_cost > 0 || $order->dropship_fee > 0) {
            $estimasiLabel = ['produk'];

            if ($order->dropship_fee > 0) {
                $estimasiLabel[] = 'dropship';
            }

            if ($order->shipping_cost > 0) {
                $estimasiLabel[] = 'ongkir';
            }

            $lines[] = '*ESTIMASI TOTAL BAYAR ('.implode(' + ', $estimasiLabel).'): Rp '.number_format($estimasiTotal, 0, ',', '.').'*';
        } else {
            $lines[] = '*TOTAL BAYAR: Rp '.number_format($estimasiTotal, 0, ',', '.').'*';
        }

        if (! empty($order->notes)) {
            $lines[] = '';
            $lines[] = '📝 *Catatan Tambahan:*';
            $lines[] = "_{$order->notes}_";
        }

        $lines[] = '';
        if ($order->type === Order::TYPE_PRE_ORDER) {
            $lines[] = '⏳ *SISTEM: PRE-ORDER (PO)*';
            $lines[] = "Halo Admin {$storeName}, saya ingin melakukan *Konfirmasi Pesanan & Pembayaran DP (Down Payment)* untuk pesanan PO ini. Mohon info nomor rekening dan total DP yang harus ditransfer. Terima kasih!";
        } else {
            $lines[] = '📦 *SISTEM: READY STOCK*';
            $lines[] = "Halo Admin {$storeName}, saya ingin melakukan *Konfirmasi Pesanan & Pembayaran Lunas* untuk pesanan ready stock ini. Mohon info total dan nomor rekening resmi. Terima kasih!";
        }

        $message = implode("\n", $lines);

        // Normalisasi UTF-8: file sumber menyimpan emoji sebagai UTF-8 asli,
        // penjagaan ini memastikan keluaran tetap valid apa pun kondisi server
        // sebelum di-encode ke URL wa.me.
        if (function_exists('mb_convert_encoding')) {
            $message = mb_convert_encoding($message, 'UTF-8', 'UTF-8');
        }

        return "https://wa.me/{$phone}?text=".rawurlencode($message);
    }
}
