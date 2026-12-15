<?php

use App\Http\Controllers\AdController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\HppController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

// ─── Auth (guest only) ───────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('register', fn () => redirect()->route('login', ['tab' => 'register']))->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ─── Protected routes ────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('bigseller', [OrderController::class, 'index'])->name('bigseller.index');
    Route::get('pesanan-kilat', [StoreController::class, 'quick'])->name('stores.quick');

    // Toko dinamis
    Route::get('toko/{store:slug}/order', [StoreController::class, 'show'])->name('stores.show.order');
    Route::get('toko/{store:slug}/iklan', [StoreController::class, 'showIklan'])->name('stores.show.iklan');
    Route::get('toko/{store:slug}/keuangan', [StoreController::class, 'showKeuangan'])->name('stores.show.keuangan');
    Route::get('toko/{store:slug}/saldo', [StoreController::class, 'showSaldo'])->name('stores.show.saldo');
    Route::get('toko/{store:slug}/saldo-cair', [StoreController::class, 'showSaldoCair'])->name('stores.show.saldo_cair');

    // Clothes
    Route::get('clothes/order', fn () => redirect()->route('stores.show.order', ['store' => 'clothes']))->name('stores.clothes.order');
    Route::get('clothes/iklan', fn () => redirect()->route('stores.show.iklan', ['store' => 'clothes']))->name('stores.clothes.iklan');
    Route::get('clothes/keuangan', fn () => redirect()->route('stores.show.keuangan', ['store' => 'clothes']))->name('stores.clothes.keuangan');
    Route::get('clothes/saldo', fn () => redirect()->route('stores.show.saldo', ['store' => 'clothes']))->name('stores.clothes.saldo');
    Route::get('clothes/saldo-cair', fn () => redirect()->route('stores.show.saldo_cair', ['store' => 'clothes']))->name('stores.clothes.saldo_cair');

    // Collection
    Route::get('collection/order', fn () => redirect()->route('stores.show.order', ['store' => 'collection']))->name('stores.collection.order');
    Route::get('collection/iklan', fn () => redirect()->route('stores.show.iklan', ['store' => 'collection']))->name('stores.collection.iklan');
    Route::get('collection/keuangan', fn () => redirect()->route('stores.show.keuangan', ['store' => 'collection']))->name('stores.collection.keuangan');
    Route::get('collection/saldo', fn () => redirect()->route('stores.show.saldo', ['store' => 'collection']))->name('stores.collection.saldo');
    Route::get('collection/saldo-cair', fn () => redirect()->route('stores.show.saldo_cair', ['store' => 'collection']))->name('stores.collection.saldo_cair');

    // H&H
    Route::get('hh/order', fn () => redirect()->route('stores.show.order', ['store' => 'hh']))->name('stores.hnh.order');
    Route::get('hh/iklan', fn () => redirect()->route('stores.show.iklan', ['store' => 'hh']))->name('stores.hnh.iklan');
    Route::get('hh/keuangan', fn () => redirect()->route('stores.show.keuangan', ['store' => 'hh']))->name('stores.hnh.keuangan');
    Route::get('hh/saldo', fn () => redirect()->route('stores.show.saldo', ['store' => 'hh']))->name('stores.hnh.saldo');
    Route::get('hh/saldo-cair', fn () => redirect()->route('stores.show.saldo_cair', ['store' => 'hh']))->name('stores.hnh.saldo_cair');

    // Semua Toko (gabungan seluruh toko)
    Route::get('total/order', [StoreController::class, 'all'])->name('stores.all.order');
    Route::get('total/iklan', [StoreController::class, 'allIklan'])->name('stores.all.iklan');
    Route::get('total/keuangan', [StoreController::class, 'allKeuangan'])->name('stores.all.keuangan');
    Route::get('total/saldo', [StoreController::class, 'allSaldo'])->name('stores.all.saldo');
    Route::get('total/saldo-cair', [StoreController::class, 'allSaldoCair'])->name('stores.all.saldo_cair');

    // Legacy redirects agar URL lama tidak 404
    Route::get('collection', fn () => redirect()->route('stores.show.order', ['store' => 'collection']))->name('stores.collection');
    Route::get('clothes', fn () => redirect()->route('stores.show.order', ['store' => 'clothes']))->name('stores.clothes');
    Route::get('hnh', fn () => redirect()->route('stores.show.order', ['store' => 'hh']))->name('stores.hnh');

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::post('import', [OrderController::class, 'import'])->name('import');
        Route::post('clear', [OrderController::class, 'clear'])->name('clear');
        Route::post('clear-store', [OrderController::class, 'clearByStore'])->name('clear.store');
        Route::patch('{order}/override', [OrderController::class, 'override'])->name('override');
        Route::get('export', [OrderController::class, 'export'])->name('export');
        Route::get('template', [OrderController::class, 'template'])->name('template');
    });

    Route::prefix('ads')->name('ads.')->group(function () {
        Route::get('/', [AdController::class, 'index'])->name('index');
        Route::post('import', [AdController::class, 'import'])->name('import');
        Route::post('manual', [AdController::class, 'storeManual'])->name('store');
        Route::patch('{ad}/cost', [AdController::class, 'updateCost'])->name('cost');
        Route::delete('{ad}', [AdController::class, 'destroy'])->name('destroy');
        Route::post('clear', [AdController::class, 'clear'])->name('clear');
        Route::post('clear-store', [AdController::class, 'clearByStore'])->name('clear.store');
    });

    Route::prefix('hpp')->name('hpp.')->group(function () {
        Route::get('/', [HppController::class, 'index'])->name('index');
        Route::post('/', [HppController::class, 'store'])->name('store');
        Route::patch('{hpp}', [HppController::class, 'update'])->name('update');
        Route::delete('{hpp}', [HppController::class, 'destroy'])->name('destroy');
        Route::post('reset', [HppController::class, 'reset'])->name('reset');
    });

    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::post('settings/stores', [SettingsController::class, 'storeStore'])->name('settings.stores.store');
    Route::patch('settings/stores/{store}', [SettingsController::class, 'updateStore'])->name('settings.stores.update');
    Route::delete('settings/stores/{store}', [SettingsController::class, 'destroyStore'])->name('settings.stores.destroy');

    Route::post('settings/sku-rules', [SettingsController::class, 'storeSkuRule'])->name('settings.sku-rules.store');
    Route::patch('settings/sku-rules/{rule}', [SettingsController::class, 'updateSkuRule'])->name('settings.sku-rules.update');
    Route::delete('settings/sku-rules/{rule}', [SettingsController::class, 'destroySkuRule'])->name('settings.sku-rules.destroy');

    Route::post('demo', [DemoController::class, 'load'])->name('demo.load');

    Route::get('api/sync/version', [SyncController::class, 'version'])->name('sync.version');
    Route::get('api/sync/changes', [SyncController::class, 'changes'])->name('sync.changes');
    Route::post('api/preload/done', function (\Illuminate\Http\Request $request) {
        $request->session()->forget('preload_cache');
        return response()->json(['ok' => true]);
    })->name('preload.done');

    Route::get('formula', fn () => view('formula'))->name('formula');
});
