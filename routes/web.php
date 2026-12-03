<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Admin\Communication as Comm;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Chat\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\ParcelBulkController;
use App\Http\Controllers\ParcelController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

// Installation and license (always reachable; see EnsureLicensed)
Route::prefix('install')->middleware('throttle:install')->group(function () {
    Route::get('/', [InstallController::class, 'show'])->name('install');
    Route::post('/database', [InstallController::class, 'database'])->name('install.database');
    Route::post('/activate', [InstallController::class, 'activate'])->middleware('throttle:license-call')->name('install.activate');
    Route::post('/check', [InstallController::class, 'recheck'])->middleware('throttle:license-call')->name('install.check');
    Route::post('/admin', [InstallController::class, 'admin'])->name('install.admin');
});

// Website / landing page
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/services', [PublicController::class, 'services'])->name('services');
Route::get('/services/{slug}', [PublicController::class, 'service'])->name('services.show');
Route::get('/contact', [PublicController::class, 'contactPage'])->name('contact.page');
Route::get('/track', [PublicController::class, 'search'])->name('track');
Route::get('/track/{code}', [PublicController::class, 'track'])->name('track.show');
Route::post('/contact', [PublicController::class, 'contact'])->middleware('throttle:5,1')->name('contact');

// WhatsApp Cloud API webhook (verification + signed status updates)
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:30,1')->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:600,1')->name('webhooks.whatsapp');

// Website live chat (guest; conversation access by secret token header)
Route::prefix('chat')->name('chat.')->group(function () {
    Route::post('/start', [ChatController::class, 'start'])->middleware('throttle:chat-start')->name('start');
    Route::get('/messages', [ChatController::class, 'poll'])->middleware('throttle:chat-poll')->name('poll');
    Route::post('/messages', [ChatController::class, 'send'])->middleware('throttle:chat-send')->name('send');
});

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
        Route::redirect('notifications', '/admin/communication/logs')->name('notifications');
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::get('license', [Admin\LicenseController::class, 'show'])->name('license');
        Route::post('license/check', [Admin\LicenseController::class, 'check'])->middleware('throttle:license-call')->name('license.check');
        Route::post('license/deactivate', [Admin\LicenseController::class, 'deactivate'])->name('license.deactivate');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::resource('tracking-statuses', Admin\TrackingStatusController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('inquiries', [Admin\InquiryController::class, 'index'])->name('inquiries.index');
        Route::patch('inquiries/{inquiry}', [Admin\InquiryController::class, 'toggle'])->name('inquiries.toggle');
        Route::delete('inquiries/{inquiry}', [Admin\InquiryController::class, 'destroy'])->name('inquiries.destroy');

        // Communication & Integrations
        Route::prefix('communication')->name('comm.')->group(function () {
            Route::get('email', [Comm\MailSettingsController::class, 'edit'])->name('mail.edit');
            Route::put('email', [Comm\MailSettingsController::class, 'update'])->name('mail.update');
            Route::post('email/test-connection', [Comm\MailSettingsController::class, 'testConnection'])->middleware('throttle:10,1')->name('mail.test-connection');
            Route::post('email/send-test', [Comm\MailSettingsController::class, 'sendTest'])->middleware('throttle:5,1')->name('mail.send-test');

            Route::get('sms', [Comm\SmsSettingsController::class, 'edit'])->name('sms.edit');
            Route::put('sms', [Comm\SmsSettingsController::class, 'update'])->name('sms.update');
            Route::post('sms/test-connection', [Comm\SmsSettingsController::class, 'testConnection'])->middleware('throttle:10,1')->name('sms.test-connection');
            Route::post('sms/send-test', [Comm\SmsSettingsController::class, 'sendTest'])->middleware('throttle:5,1')->name('sms.send-test');

            Route::get('whatsapp', [Comm\WhatsAppSettingsController::class, 'edit'])->name('whatsapp.edit');
            Route::put('whatsapp', [Comm\WhatsAppSettingsController::class, 'update'])->name('whatsapp.update');
            Route::put('whatsapp/api', [Comm\WhatsAppSettingsController::class, 'updateApi'])->name('whatsapp.api.update');
            Route::post('whatsapp/api/test-connection', [Comm\WhatsAppSettingsController::class, 'testConnection'])->middleware('throttle:10,1')->name('whatsapp.test-connection');
            Route::post('whatsapp/api/send-test', [Comm\WhatsAppSettingsController::class, 'sendTest'])->middleware('throttle:5,1')->name('whatsapp.send-test');
            Route::post('whatsapp/templates/sync', [Comm\WhatsAppSettingsController::class, 'syncTemplates'])->middleware('throttle:10,1')->name('whatsapp.templates.sync');
            Route::post('whatsapp/templates', [Comm\WhatsAppSettingsController::class, 'storeTemplate'])->name('whatsapp.templates.store');
            Route::delete('whatsapp/templates/{whatsappTemplate}', [Comm\WhatsAppSettingsController::class, 'destroyTemplate'])->name('whatsapp.templates.destroy');

            Route::get('chat', [Comm\ChatInboxController::class, 'index'])->name('chat.index');
            Route::get('chat/unread', [Comm\ChatInboxController::class, 'unread'])->name('chat.unread');
            Route::get('chat/settings', [Comm\ChatSettingsController::class, 'edit'])->name('chat.settings');
            Route::put('chat/settings', [Comm\ChatSettingsController::class, 'update'])->name('chat.settings.update');
            Route::get('chat/{conversation}', [Comm\ChatInboxController::class, 'show'])->name('chat.show');
            Route::get('chat/{conversation}/poll', [Comm\ChatInboxController::class, 'poll'])->name('chat.poll');
            Route::post('chat/{conversation}/reply', [Comm\ChatInboxController::class, 'reply'])->name('chat.reply');
            Route::patch('chat/{conversation}/status', [Comm\ChatInboxController::class, 'status'])->name('chat.status');
            Route::delete('chat/{conversation}', [Comm\ChatInboxController::class, 'destroy'])->name('chat.destroy');

            Route::get('templates', [Comm\TemplateController::class, 'index'])->name('templates.index');
            Route::get('templates/{template}', [Comm\TemplateController::class, 'edit'])->name('templates.edit');
            Route::put('templates/{template}', [Comm\TemplateController::class, 'update'])->name('templates.update');
            Route::post('templates/{template}/preview', [Comm\TemplateController::class, 'preview'])->name('templates.preview');
            Route::post('templates/{template}/restore', [Comm\TemplateController::class, 'restore'])->name('templates.restore');
            Route::patch('templates/{template}/toggle', [Comm\TemplateController::class, 'toggle'])->name('templates.toggle');

            Route::get('logs', [Comm\LogController::class, 'index'])->name('logs.index');
            Route::get('logs/{log}', [Comm\LogController::class, 'show'])->name('logs.show');
            Route::post('logs/retry', [Comm\LogController::class, 'retryFailed'])->name('logs.retry-failed');
            Route::post('logs/{log}/retry', [Comm\LogController::class, 'retry'])->name('logs.retry');
        });
    });
});
