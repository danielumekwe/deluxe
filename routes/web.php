<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ParcelBulkController;
use App\Http\Controllers\ParcelController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// Website / landing page
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/services', [PublicController::class, 'services'])->name('services');
Route::get('/services/{slug}', [PublicController::class, 'service'])->name('services.show');
Route::get('/contact', [PublicController::class, 'contactPage'])->name('contact.page');
Route::get('/track', [PublicController::class, 'search'])->name('track');
Route::get('/track/{code}', [PublicController::class, 'track'])->name('track.show');
Route::post('/contact', [PublicController::class, 'contact'])->middleware('throttle:5,1')->name('contact');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::put('/dashboard/widgets', [DashboardController::class, 'widgets'])->name('dashboard.widgets');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Parcels (scoped to each panel by policy + visibleTo scope)
    Route::get('/parcels/import', [ParcelBulkController::class, 'importForm'])->name('parcels.import');
    Route::post('/parcels/import', [ParcelBulkController::class, 'import'])->name('parcels.import.store');
    Route::get('/parcels/import/template', [ParcelBulkController::class, 'template'])->name('parcels.import.template');
    Route::get('/parcels/export', [ParcelBulkController::class, 'export'])->name('parcels.export');
    Route::post('/parcels/bulk', [ParcelBulkController::class, 'bulk'])->name('parcels.bulk');
    Route::resource('parcels', ParcelController::class)->except('destroy');
    Route::delete('/parcels/{parcel}', [ParcelController::class, 'destroy'])->middleware('role:admin')->name('parcels.destroy');
    Route::post('/parcels/{parcel}/status', [ParcelController::class, 'status'])->name('parcels.status');
    Route::post('/parcels/{parcel}/rider', [ParcelController::class, 'assign'])->name('parcels.assign');
    Route::post('/parcels/{parcel}/cancel', [ParcelController::class, 'cancel'])->name('parcels.cancel');
    Route::get('/parcels/{parcel}/label', [ParcelController::class, 'label'])->name('parcels.label');

    // Payments
    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::get('/payouts/balances', [PayoutController::class, 'balances'])->middleware('role:admin,branch_manager,branch_staff')->name('payouts.balances');
    Route::get('/payouts/{payout}', [PayoutController::class, 'show'])->name('payouts.show');
    Route::middleware('role:admin')->group(function () {
        Route::post('/payouts', [PayoutController::class, 'store'])->name('payouts.store');
        Route::post('/payouts/{payout}/paid', [PayoutController::class, 'markPaid'])->name('payouts.paid');
        Route::delete('/payouts/{payout}', [PayoutController::class, 'destroy'])->name('payouts.destroy');
    });

    // Team management for branch managers (staff + riders) and merchant owners (merchant staff)
    Route::resource('team', TeamController::class)->except('show')->parameters(['team' => 'member'])
        ->middleware('role:branch_manager,merchant');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::resource('branches', Admin\BranchController::class)->except('show');
        Route::resource('merchants', Admin\MerchantController::class);
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports');
        Route::get('notifications', [Admin\SettingController::class, 'notifications'])->name('notifications');
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/test-sms', [Admin\SettingController::class, 'testSms'])->name('settings.test-sms');
        Route::resource('tracking-statuses', Admin\TrackingStatusController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('inquiries', [Admin\InquiryController::class, 'index'])->name('inquiries.index');
        Route::patch('inquiries/{inquiry}', [Admin\InquiryController::class, 'toggle'])->name('inquiries.toggle');
        Route::delete('inquiries/{inquiry}', [Admin\InquiryController::class, 'destroy'])->name('inquiries.destroy');
    });
});
