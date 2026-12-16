<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard (Owner lihat laba bersih penuh; cabang lihat omzet & order cabangnya)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [DashboardController::class, 'exportCsv'])->name('dashboard.export');

    // Transaksi POS, Resep & Antrian Order/Faset
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/payment', [OrderController::class, 'addPayment'])->name('orders.payment');
    Route::post('/orders/{order}/sales', [OrderController::class, 'reassignSales'])->name('orders.sales');

    // Gudang, Matriks Lensa SPH/CYL, Mutasi 3 Lokasi, Opname & Lensa Pecah
    Route::get('/warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
    Route::post('/warehouses/products', [WarehouseController::class, 'storeProduct'])->name('warehouses.products.store');
    Route::post('/warehouses/transfer', [WarehouseController::class, 'transfer'])->name('warehouses.transfer');
    Route::post('/warehouses/opname', [WarehouseController::class, 'opname'])->name('warehouses.opname');
    Route::post('/warehouses/broken-lens', [WarehouseController::class, 'recordBrokenLens'])->name('warehouses.broken-lens');

    // Komisi Sales Freelance & Pegawai
    Route::get('/commissions', [CommissionController::class, 'index'])->name('commissions.index');
    Route::post('/commissions/sales', [CommissionController::class, 'storeSales'])->name('commissions.sales.store');

    // Bot WhatsApp & Pengingat Kontrol 6 Bulan
    Route::get('/whatsapp', [WhatsAppController::class, 'index'])->name('whatsapp.index');
    Route::post('/whatsapp/send-reminders', [WhatsAppController::class, 'sendReminders'])->name('whatsapp.send-reminders');
    Route::post('/whatsapp/send-order/{order}', [WhatsAppController::class, 'sendOrderMessage'])->name('whatsapp.send-order');

    // Rute Khusus Owner (HPP, Tutup Buku Komisi, Pengeluaran Ops, Pengaturan White-Label)
    Route::middleware('role:owner')->group(function () {
        Route::post('/commissions/payout', [CommissionController::class, 'payout'])->name('commissions.payout');
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
