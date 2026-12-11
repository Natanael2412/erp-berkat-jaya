<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ManualJournalController;
use App\Http\Controllers\OpeningBalanceController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ===== Owner saja: keuangan, akuntansi, saldo awal, & pembuatan/penutupan PO =====
    // Didaftarkan lebih dulu agar `purchase-orders/create` & `purchase-orders/products/...` tidak tertangkap oleh `{purchase_order}`.
    Route::middleware('role:owner')->group(function () {
        Route::get('purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
        Route::get('purchase-orders/products/{product}/pricing-info', [PurchaseOrderController::class, 'productPricing'])->name('purchase-orders.product-pricing');
        Route::post('purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
        Route::post('purchase-orders/{purchase_order}/complete', [PurchaseOrderController::class, 'markAsComplete'])->name('purchase-orders.complete');
        Route::post('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::post('purchase-orders/{purchase_order}/pay', [PurchaseOrderController::class, 'markAsPaid'])->name('purchase-orders.pay');
        Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

        Route::get('opening-balances', [OpeningBalanceController::class, 'index'])->name('opening-balances.index');
        Route::post('opening-balances/draft', [OpeningBalanceController::class, 'saveDraft'])->name('opening-balances.draft');
        Route::post('opening-balances/lock', [OpeningBalanceController::class, 'lock'])->name('opening-balances.lock');
        Route::post('opening-balances/{opening_balance_item}/settle', [OpeningBalanceController::class, 'settle'])->name('opening-balances.settle');

        Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::post('accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');

        Route::get('journals', [ReportController::class, 'journals'])->name('reports.journals');
        Route::get('journals/create', [ManualJournalController::class, 'create'])->name('journals.create');
        Route::post('journals', [ManualJournalController::class, 'store'])->name('journals.store');
        Route::get('ledger', [ReportController::class, 'ledger'])->name('reports.ledger');
        Route::get('trial-balance', [ReportController::class, 'trialBalance'])->name('reports.trial-balance');
        Route::get('income-statement', [ReportController::class, 'incomeStatement'])->name('reports.income-statement');
        Route::get('balance-sheet', [ReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
        Route::get('payables', [ReportController::class, 'payables'])->name('reports.payables');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // ===== Owner & Admin Persediaan: operasional =====
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('units', UnitController::class)->only(['index', 'store', 'update']);
        Route::resource('suppliers', SupplierController::class)->except(['show', 'destroy']);
        Route::resource('products', ProductController::class)->except(['destroy']);
        Route::post('products/{product}/write-off', [ProductController::class, 'writeOffProduct'])->name('products.write-off');
        Route::post('products/{product}/batches/{batch}/write-off', [ProductController::class, 'writeOffBatch'])->name('products.batches.write-off');

        Route::resource('purchase-orders', PurchaseOrderController::class)->only(['index', 'show']);
        Route::get('purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'receiveForm'])->name('purchase-orders.receive.form');
        Route::post('purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        Route::get('purchase-orders/{purchase_order}/return', [PurchaseOrderController::class, 'returnForm'])->name('purchase-orders.return.form');
        Route::post('purchase-orders/{purchase_order}/return', [PurchaseOrderController::class, 'returnGoods'])->name('purchase-orders.return');
        Route::post('purchase-returns/{purchase_return}/confirm-replacement', [PurchaseOrderController::class, 'confirmReplacement'])->name('purchase-returns.confirm-replacement');
        Route::post('purchase-returns/{purchase_return}/convert-settlement', [PurchaseOrderController::class, 'convertReturnSettlement'])->name('purchase-returns.convert-settlement');

        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::get('sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
        Route::post('sales/{sale}/payment-proof', [SaleController::class, 'uploadProof'])->name('sales.upload-proof');
    });

    // ===== Kasir & Owner: POS =====
    Route::middleware('role:owner,cashier')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])->middleware('throttle:60,1')->name('pos.checkout');
        Route::get('/pos/receipt/{sale}', [PosController::class, 'receipt'])->name('pos.receipt');
    });
});

require __DIR__.'/auth.php';
