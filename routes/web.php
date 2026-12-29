<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\UnitTypeController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DispensedMedicineController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\MedicalSupplyAuthController;
use App\Http\Controllers\MedicalSupplyItemController;
use App\Http\Controllers\MedicalSupplyProfileController;

// Public routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

// Medical supply public auth routes
Route::prefix('medical-supply')->name('medical-supply.')->group(function () {
    Route::get('/login', [MedicalSupplyAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [MedicalSupplyAuthController::class, 'login'])->name('login.submit');
    // Logout works with GET and POST so it never lands on a 419/405 page.
    Route::match(['get', 'post'], '/logout', [MedicalSupplyAuthController::class, 'logout'])->name('logout');
});

// Protected routes
Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Unauthorized Access Page (accessible to any authenticated user)
    Route::get('/unauthorized', function () {
        return view('errors.unauthorized');
    })->name('unauthorized');

    // Medical supply protected routes
    Route::middleware(['medical-supply'])->prefix('medical-supply')->name('medical-supply.')->group(function () {
        Route::get('/', fn () => redirect()->route('medical-supply.items.index'));
        Route::get('/items', [MedicalSupplyItemController::class, 'index'])->name('items.index')->middleware('permission:medical_supply_medicines');
        Route::get('/items/print', [MedicalSupplyItemController::class, 'print'])->name('items.print')->middleware('permission:medical_supply_medicines');
        Route::post('/items/export-pdf', [MedicalSupplyItemController::class, 'exportPdf'])->name('items.export-pdf')->middleware('permission:medical_supply_medicines');
        Route::post('/items', [MedicalSupplyItemController::class, 'store'])->name('items.store')->middleware('permission:medical_supply_medicines');
        Route::put('/items/{medicalSupplyItem}', [MedicalSupplyItemController::class, 'update'])->name('items.update')->middleware('permission:medical_supply_medicines');
        Route::delete('/items/{medicalSupplyItem}', [MedicalSupplyItemController::class, 'destroy'])->name('items.destroy')->middleware('permission:medical_supply_medicines');
        Route::post('/stores', [MedicalSupplyItemController::class, 'storeStore'])->name('stores.store')->middleware('permission:medical_supply_medicines');
        Route::post('/units', [MedicalSupplyItemController::class, 'storeUnit'])->name('units.store')->middleware('permission:medical_supply_medicines');

        // Medical supply user profile
        Route::get('/profile', [MedicalSupplyProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [MedicalSupplyProfileController::class, 'update'])->name('profile.update');
    });

    // Normal pharmacy routes (blocked for medical-supply users)
    Route::middleware(['block-medical-supply'])->group(function () {
        // Dashboard
        Route::get('/index', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard');

        // Medicines Search (Public for all pharmacists)
        Route::get('/medicines/search', [MedicineController::class, 'search'])->name('medicines.search');

        // User Permissions Management (Esraa and Reem Only)
        Route::get('/permissions', [\App\Http\Controllers\PermissionController::class, 'index'])->name('permissions.index');
        Route::post('/permissions', [\App\Http\Controllers\PermissionController::class, 'update'])->name('permissions.update');
        Route::get('/permissions/init', [\App\Http\Controllers\PermissionController::class, 'initTable']);

        // Users
        Route::resource('users', UserController::class)->middleware('permission:users');

        // Medicines Management
        Route::resource('medicines', MedicineController::class)->except(['search'])->middleware('permission:medicines');
        Route::post('/medicines/{medicine}/update', [MedicineController::class, 'update'])->name('medicines.update.post')->middleware('permission:medicines');
        Route::post('/medicines/{medicine}/delete', [MedicineController::class, 'destroy'])->name('medicines.destroy.post')->middleware('permission:medicines');

        // Unit Types
        Route::resource('units', UnitTypeController::class)->except(['show'])->middleware('permission:units');
        Route::post('/units/{unitType}/update', [UnitTypeController::class, 'update'])->name('units.update.post')->middleware('permission:units');
        Route::post('/units/{unitType}/delete', [UnitTypeController::class, 'destroy'])->name('units.destroy.post')->middleware('permission:units');

        // Stock
        Route::resource('stock', StockController::class)->except(['show', 'destroy'])->middleware('permission:stock');

        // Stock Transfer
        Route::get('/stock-transfer', [\App\Http\Controllers\StockTransferController::class, 'index'])->name('stock-transfer.index')->middleware('permission:stock_transfer');
        Route::get('/stock-transfer/filter', [\App\Http\Controllers\StockTransferController::class, 'filter'])->name('stock-transfer.filter')->middleware('permission:stock_transfer');
        Route::post('/stock-transfer', [\App\Http\Controllers\StockTransferController::class, 'transfer'])->name('stock-transfer.transfer')->middleware('permission:stock_transfer');

        // Referral Number Check
        Route::get('/check-referral-number', function (\Illuminate\Http\Request $r) {
            return response()->json(['exists' => false]);
        })->name('check-referral-number');

        // Offline drafts (local-first autosave)
        Route::get('/drafts/mine', [DraftController::class, 'mine'])->name('drafts.mine');
        Route::post('/drafts/sync', [DraftController::class, 'sync'])->name('drafts.sync');

        // Draft recovery - owner account (1001) or users granted the "drafts" permission
        Route::middleware('draft-admin')->group(function () {
            Route::get('/drafts', [DraftController::class, 'index'])->name('drafts.index');
            Route::post('/drafts/settings/purge', [DraftController::class, 'togglePurge'])->name('drafts.settings.purge');
            Route::post('/drafts/settings/transfer', [DraftController::class, 'toggleStockTransfer'])->name('drafts.settings.transfer');
            Route::post('/drafts/settings/backup', [DraftController::class, 'backupNow'])->name('drafts.settings.backup');
            Route::post('/drafts/user/{user}/finalize', [DraftController::class, 'finalizeUser'])->name('drafts.finalize-user');
            Route::post('/drafts/user/{user}/discard', [DraftController::class, 'discardUser'])->name('drafts.discard-user');
            Route::post('/drafts/{draft}/finalize', [DraftController::class, 'finalize'])->name('drafts.finalize');
            Route::post('/drafts/{draft}/update', [DraftController::class, 'update'])->name('drafts.update');
            Route::delete('/drafts/{draft}', [DraftController::class, 'discard'])->name('drafts.discard');
        });

        // Dispensed Medicines
        Route::get('/dispensed-medicines', [DispensedMedicineController::class, 'index'])->name('dispensed-medicines.index')->middleware('permission:dispensed_medicines');
        Route::get('/dispensed-medicines/create', [DispensedMedicineController::class, 'create'])->name('dispensed-medicines.create')->middleware('permission:dispensed_medicines');
        Route::post('/dispensed-medicines', [DispensedMedicineController::class, 'store'])->name('dispensed-medicines.store')->middleware('permission:dispensed_medicines');
        Route::post('/dispensed-medicines/{dispensed_medicine}/update', [DispensedMedicineController::class, 'update'])->name('dispensed-medicines.update')->middleware('permission:dispensed_medicines');
        Route::delete('/dispensed-medicines/{dispensed_medicine}', [DispensedMedicineController::class, 'destroy'])->name('dispensed-medicines.destroy')->middleware('permission:dispensed_medicines');

        // Invoices
        Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print')->middleware('permission:invoice_list');
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index')->middleware('permission:invoice_list');
        Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create')->middleware('permission:invoice_create');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('permission:invoice_create');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show')->middleware('permission:invoice_list');
        Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy')->middleware('permission:invoice_list');
        Route::post('/invoices/{invoice}/update', [InvoiceController::class, 'update'])->name('invoices.update')->middleware('permission:invoice_list');

        // Reports
        Route::get('/reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly')->middleware('permission:report_monthly');
        Route::get('/reports/daily', [ReportController::class, 'daily'])->name('reports.daily')->middleware('permission:report_monthly');
        Route::get('/reports/clinic', [ReportController::class, 'clinic'])->name('reports.clinic')->middleware('permission:report_monthly');
        Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory')->middleware('permission:report_inventory');

        // Notifications
        Route::post('/notifications/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');
        Route::post('/notifications/{id}/mark-read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.markRead');
    });
});

