<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MonthlyOrderRecapExportController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\PreOrderExportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\UpdatePasswordController;
use App\Http\Controllers\UserExportController;

/*
|--------------------------------------------------------------------------
| Web Routes - Ragela Hijab
|--------------------------------------------------------------------------
*/

// Public Storefront Routes
Route::get('/health', fn () => response('ok', 200)->header('Content-Type', 'text/plain'))->name('health');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/event/{slug}', [EventController::class, 'show'])->name('event.show');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('product.show');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.post');
    Route::get('/daftar', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/keluar', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/akun/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/akun/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/akun/ubah-sandi', [UpdatePasswordController::class, 'edit'])->name('password.edit');
    Route::put('/akun/ubah-sandi', [UpdatePasswordController::class, 'update'])->name('password.update');
});

// Halaman error khusus admin (akses langsung)
Route::middleware('auth')->group(function () {
    Route::get('/admin-ngapain-belanja', [CartController::class, 'adminBlocked'])->name('admin.ngapain-belanja');
    Route::get('/errors/admin-checkout', [CartController::class, 'adminBlocked'])->name('errors.admin-checkout');
    Route::get('/error/admin-belanja', [CartController::class, 'adminBlocked'])->name('error.admin-belanja');
});

// Keranjang Belanja (Wajib Login)
Route::middleware('auth')->prefix('keranjang')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/tambah/{product}', [CartController::class, 'add'])->name('add');
    Route::post('/beli-langsung/{product}', [CartController::class, 'buyNow'])->name('buy-now');
    Route::patch('/update/{item}', [CartController::class, 'update'])->name('update');
    Route::delete('/hapus/{item}', [CartController::class, 'remove'])->name('remove');
    Route::get('/checkout', [CartController::class, 'checkoutForm'])->name('checkout.form');
    Route::post('/checkout', [CartController::class, 'checkout'])->name('checkout');

    Route::get('/ongkir/wilayah/provinsi', [ShippingController::class, 'provinces'])->name('shipping.provinces');
    Route::get('/ongkir/wilayah/kota/{provinceId}', [ShippingController::class, 'cities'])->whereNumber('provinceId')->name('shipping.cities');
    Route::get('/ongkir/wilayah/kecamatan/{cityId}', [ShippingController::class, 'districts'])->whereNumber('cityId')->name('shipping.districts');
    Route::get('/ongkir/wilayah/kelurahan/{districtId}', [ShippingController::class, 'subdistricts'])->whereNumber('districtId')->name('shipping.subdistricts');
    Route::post('/ongkir/estimasi', [ShippingController::class, 'estimate'])->name('shipping.estimate');
    Route::get('/admin-blocked', [CartController::class, 'adminBlocked'])->name('admin-blocked');
    Route::get('/blocked', [CartController::class, 'adminBlocked'])->name('blocked');
    Route::get('/checkout-blocked', [CartController::class, 'adminBlocked'])->name('checkout.blocked');
    Route::get('/checkout-forbidden', [CartController::class, 'adminBlocked'])->name('checkout.forbidden');
    Route::get('/ngapain-belanja', [CartController::class, 'adminBlocked'])->name('ngapain-belanja');
});

// Riwayat Pesanan Pembeli (Wajib Login)
Route::middleware('auth')->group(function () {
    Route::get('/pesanan-saya', [OrderHistoryController::class, 'index'])->name('orders.history');
    Route::get('/rincian-tagihan', [OrderHistoryController::class, 'billingIndex'])->name('orders.billing.index');
    Route::get('/pesanan/{order:order_number}/rincian-tagihan', [OrderHistoryController::class, 'billing'])->name('orders.billing');
    Route::post('/pesanan/{order}/batalkan', [OrderHistoryController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order}/konfirmasi-ulang', [OrderHistoryController::class, 'reconfirm'])->name('orders.reconfirm');
    Route::get('/pesanan/{order}/invoice.pdf', [PreOrderExportController::class, 'exportInvoicePdf'])->name('orders.invoice.pdf');
});

// Rekap Pre-Order Exports (Excel/Spreadsheet & PDF)
Route::prefix('rekap-preorder')->name('preorder.export.')->group(function () {
    Route::get('/{product}/spreadsheet', [PreOrderExportController::class, 'exportSpreadsheet'])->name('spreadsheet');
    Route::get('/{product}/pdf', [PreOrderExportController::class, 'exportPdf'])->name('pdf');
});

// Rekap Bulanan Pelanggan (PDF, khusus admin)
Route::get('/rekap-bulanan/pdf', [MonthlyOrderRecapExportController::class, 'exportPdf'])
    ->middleware('auth')
    ->name('recap.monthly.pdf');
Route::get('/rekap-bulanan/user/{user}/pdf', [MonthlyOrderRecapExportController::class, 'exportUserPdf'])
    ->middleware('auth')
    ->name('recap.monthly.user.pdf');

// Export Data Pengguna (Excel, khusus admin)
Route::get('/rekap-pengguna/spreadsheet', [UserExportController::class, 'exportSpreadsheet'])
    ->middleware('auth')
    ->name('users.export.spreadsheet');
