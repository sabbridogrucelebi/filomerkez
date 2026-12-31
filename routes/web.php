<?php

/**
 * ╔══════════════════════════════════════════════════════════════════════════╗
 * ║  WEB PANEL ROUTES                                                        ║
 * ║  If you add functionality here that is also relevant for mobile users,   ║
 * ║  you MUST add the equivalent endpoint to routes/api.php and the          ║
 * ║  corresponding screen/api call in mobile-app/.                           ║
 * ║  Web-only routes (admin-panel/companies, exports, email previews) are    ║
 * ║  exempt — see WEB_MOBIL_SENKRON_KURALLARI.md for the exemption list.     ║
 * ╚══════════════════════════════════════════════════════════════════════════╝
 */

use App\Models\Trip;
use App\Models\Fuel;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\VehicleMaintenance;
use App\Models\Fleet\Driver;
use App\Models\Fleet\Vehicle;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TripController;
use App\Http\Controllers\FuelController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RouteStopController;
use App\Http\Controllers\FuelStationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\CompanyUserController;
use App\Http\Controllers\ServiceRouteController;
use App\Http\Controllers\CompanySettingsController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\TrafficPenaltyController;
use App\Http\Controllers\CustomerContractController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\CustomerPortalUserController;
use App\Http\Controllers\CustomerServiceRouteController;
use App\Http\Controllers\VehicleTrackingController;
use App\Http\Controllers\SharedPlaybackController;
use App\Http\Controllers\TelegramKaskoNotificationController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\CompanyController as SuperAdminCompanyController;

require __DIR__.'/insurer.php';

Route::get('/', function () {
    return redirect()->route('login');
});

// Taşeron (Ortak Girişim) Portalı
Route::prefix('portal/jv/{token}')->name('portal.jv.')->group(function () {
    Route::get('/', [\App\Http\Controllers\JointVenturePortalController::class, 'index'])->name('index');
    Route::get('/routes/{route}/documents', [\App\Http\Controllers\JointVenturePortalController::class, 'documents'])->name('documents.index');
    Route::post('/routes/{route}/documents', [\App\Http\Controllers\JointVenturePortalController::class, 'storeDocument'])->name('documents.store');
    Route::delete('/routes/{route}/documents/{document}', [\App\Http\Controllers\JointVenturePortalController::class, 'destroyDocument'])->name('documents.destroy');
});

// Sistem bakımı: cPanel'de terminal yok; yalnızca oturum açmış firma yöneticisi çalıştırabilir
Route::middleware(['auth', 'company_admin', 'throttle:6,1'])->group(function () {
    Route::get('/run-migrations', [\App\Http\Controllers\SystemMaintenanceController::class, 'migrate']);
    Route::get('/clear-cache-now', [\App\Http\Controllers\SystemMaintenanceController::class, 'clearCache']);
});

/*
|--------------------------------------------------------------------------
| PUBLIC PAGES (Privacy Policy - required by App Store & Google Play)
|--------------------------------------------------------------------------
*/
Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

Route::get('/gizlilik', function () {
    return view('privacy-policy');
})->name('gizlilik');

/*
|--------------------------------------------------------------------------
| CRON TRIGGER (cPanel uyumlu — auth gerektirmez)
| cPanel cron komutu: curl -s "https://domain.com/app/cron/backup?key=spilot-cron-2026" > /dev/null
|--------------------------------------------------------------------------
*/
Route::get('/cron/backup', [\App\Http\Controllers\BackupController::class, 'cronTrigger'])->middleware('throttle:4,1');

Route::get('/cron/maintenance-check', function (\Illuminate\Http\Request $request) {
    if ($request->key !== 'filo-deploy-2026') {
        abort(403, 'Yetkisiz erişim');
    }
    \Illuminate\Support\Facades\Artisan::call('maintenance:check-health');
    return "Bakım kontrolü çalıştırıldı: " . \Illuminate\Support\Facades\Artisan::output();
});

/*
|--------------------------------------------------------------------------
| PUBLIC VEHICLE IMAGE UPLOAD
|--------------------------------------------------------------------------
*/
Route::controller(\App\Http\Controllers\VehiclePhotoController::class)->middleware('throttle:60,1')->group(function () {
    Route::get('/foto/{token}', 'show')->where('token', '[A-Za-z0-9]{40}')->name('photo-links.show');
    Route::post('/foto/{token}', 'store')->where('token', '[A-Za-z0-9]{40}')->name('photo-links.store');
    // Süresiz eski bağlantılar (mobil uygulama ve daha önce gönderilenler)
    Route::get('/vehicle-photo-upload/{vehicle}/{token}', 'showVehicle')->whereNumber('vehicle')->name('vehicles.public-images.form');
    Route::post('/vehicle-photo-upload/{vehicle}/{token}', 'storeVehicle')->whereNumber('vehicle')->name('vehicles.public-images.store');
});

Route::get('/dashboard', \App\Http\Controllers\HomeController::class)
    ->middleware(['auth', 'verified', 'permission:dashboard.view'])->name('dashboard');

Route::get('/vehicle-tracking', [\App\Http\Controllers\LiveTrackingController::class, 'index'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.index');

Route::get('/vehicle-tracking/live', [\App\Http\Controllers\LiveTrackingController::class, 'liveData'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.live');

Route::get('/vehicle-tracking/history', [\App\Http\Controllers\LiveTrackingController::class, 'historyData'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.history');

Route::post('/vehicle-tracking/assign-imei', [\App\Http\Controllers\LiveTrackingController::class, 'assignImei'])
    ->middleware(['auth', 'permission:vehicles.edit'])
    ->name('vehicle-tracking.assign-imei');

Route::post('/vehicle-tracking/share', [\App\Http\Controllers\SharedPlaybackController::class, 'generateLink'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle.tracking.share');

// --- TANIMLAMALAR PANELİ ---
use App\Http\Controllers\LiveTrackingController;

Route::post('/fix-konum', function() {
    $deleted = \App\Models\Fleet\VehicleLocation::where('latitude', 41.0082)->where('longitude', 28.9784)->delete();
    return response()->json(['success' => true, 'count' => $deleted]);
})->middleware(['auth', 'permission:vehicles.edit'])->name('fix-konum');

Route::get('/vehicle-tracking/definitions', [LiveTrackingController::class, 'definitions'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.definitions');

Route::get('/vehicle-tracking/reports', [LiveTrackingController::class, 'reports'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.reports');

Route::get('/vehicle-tracking/reports/data', [\App\Http\Controllers\Api\V1\ReportsApiController::class, 'dashboardData'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.reports.data');

Route::get('/vehicle-tracking/reports/working', [\App\Http\Controllers\Api\V1\ReportsApiController::class, 'workingReportData'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.reports.working');

Route::get('/vehicle-tracking/reports/first-ignition', [\App\Http\Controllers\Api\V1\ReportsApiController::class, 'firstIgnitionReportData'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.reports.first-ignition');

Route::get('/vehicle-tracking/reports/speed-alarm', [\App\Http\Controllers\Api\V1\ReportsApiController::class, 'speedAlarmReportData'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.reports.speed-alarm');

Route::get('/vehicle-tracking/reports/idle-time', [\App\Http\Controllers\Api\V1\ReportsApiController::class, 'idleTimeReportData'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.reports.idle-time');

// Wizard routes
Route::post('/vehicle-tracking/wizard/check-imei', [\App\Http\Controllers\LiveTrackingController::class, 'wizardCheckImei'])
    ->middleware(['auth', 'permission:vehicles.edit'])
    ->name('vehicle-tracking.wizard.check-imei');

Route::post('/vehicle-tracking/wizard/store', [\App\Http\Controllers\LiveTrackingController::class, 'wizardStore'])
    ->middleware(['auth', 'permission:vehicles.edit'])
    ->name('vehicle-tracking.wizard.store');

Route::post('/vehicle-tracking/wizard/verify-password', [\App\Http\Controllers\LiveTrackingController::class, 'wizardVerifyPassword'])
    ->middleware(['auth', 'permission:vehicles.edit'])
    ->name('vehicle-tracking.wizard.verify-password');

Route::post('/vehicle-tracking/wizard/remove-device', [\App\Http\Controllers\LiveTrackingController::class, 'wizardRemoveDevice'])
    ->middleware(['auth', 'permission:vehicles.edit'])
    ->name('vehicle-tracking.wizard.remove-device');

// Alarms
Route::post('/vehicle-tracking/definitions/alarms', [\App\Http\Controllers\LiveTrackingController::class, 'storeAlarm'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.alarms.store');
Route::patch('/vehicle-tracking/definitions/alarms/{alarm}/toggle', [\App\Http\Controllers\LiveTrackingController::class, 'toggleAlarm'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.alarms.toggle');
Route::delete('/vehicle-tracking/definitions/alarms/{alarm}', [\App\Http\Controllers\LiveTrackingController::class, 'destroyAlarm'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.alarms.destroy');

// Geofences
Route::post('/vehicle-tracking/definitions/geofences', [\App\Http\Controllers\LiveTrackingController::class, 'storeGeofence'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.geofences.store');
Route::delete('/vehicle-tracking/definitions/geofences/{geofence}', [\App\Http\Controllers\LiveTrackingController::class, 'destroyGeofence'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.geofences.destroy');

// Work Schedules
Route::post('/vehicle-tracking/definitions/schedules', [\App\Http\Controllers\LiveTrackingController::class, 'storeSchedule'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.schedules.store');
Route::delete('/vehicle-tracking/definitions/schedules/{schedule}', [\App\Http\Controllers\LiveTrackingController::class, 'destroySchedule'])
    ->middleware(['auth', 'permission:vehicle_tracking.view'])
    ->name('vehicle-tracking.schedules.destroy');



Route::middleware('auth')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | TELEGRAM KASKO BİLDİRİMLERİ
    |--------------------------------------------------------------------------
    */
    Route::get('/telegram-kasko/migrate', [TelegramKaskoNotificationController::class, 'migrateStorage'])
        ->middleware('permission:telegram.manage')
        ->name('telegram-kasko.migrate');
    Route::get('/telegram-kasko', [TelegramKaskoNotificationController::class, 'index'])
        ->middleware('permission:telegram.manage')
        ->name('telegram-kasko.index');
    Route::put('/telegram-kasko', [TelegramKaskoNotificationController::class, 'update'])
        ->middleware('permission:telegram.manage')
        ->name('telegram-kasko.update');
    Route::post('/telegram-kasko/test', [TelegramKaskoNotificationController::class, 'sendTest'])
        ->middleware('permission:telegram.manage')
        ->name('telegram-kasko.test');
    Route::post('/telegram-kasko/connect', [TelegramKaskoNotificationController::class, 'connect'])
        ->middleware(['permission:telegram.manage', 'throttle:6,1'])->name('telegram-kasko.connect');
    Route::post('/telegram-kasko/bots/{channel}/connect', [TelegramKaskoNotificationController::class, 'connectDateBot'])
        ->middleware(['permission:telegram.manage', 'throttle:6,1'])->name('telegram-kasko.bots.connect');
    Route::put('/telegram-kasko/bots/{channel}', [TelegramKaskoNotificationController::class, 'updateChannel'])
        ->middleware('permission:telegram.manage')->name('telegram-kasko.bots.update');
    Route::post('/telegram-kasko/bots/{channel}/test', [TelegramKaskoNotificationController::class, 'testChannel'])
        ->middleware(['permission:telegram.manage', 'throttle:6,1'])->name('telegram-kasko.bots.test');
    Route::post('/telegram-kasko/run-now', [TelegramKaskoNotificationController::class, 'runNow'])
        ->middleware(['permission:telegram.manage', 'throttle:6,1'])->name('telegram-kasko.run-now');

    /*
    |--------------------------------------------------------------------------
    | CHAT (MESSAGING)
    |--------------------------------------------------------------------------
    */
    Route::get('/chat', function () { return view('chat.index'); })->name('chat.index');

    /*
    |--------------------------------------------------------------------------
    | CHAT (MESSAGING) API FOR WEB
    |--------------------------------------------------------------------------
    */
    Route::prefix('chat-api')->group(function () {
        Route::get('/users', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'users']);
        Route::get('/conversations', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'conversations']);
        Route::post('/conversations', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'storeConversation']);
        Route::delete('/conversations/{conversation}', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'deleteConversation']);
        Route::post('/conversations/bulk-delete', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'bulkDeleteConversations']);
        Route::get('/conversations/{conversation}/messages', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'messages']);
        Route::post('/conversations/{conversation}/messages', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'sendMessage']);
        Route::delete('/conversations/{conversation}/messages/{message}', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'deleteMessage']);
        Route::post('/conversations/{conversation}/call', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'handleCall']);
        Route::post('/profile-photo', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'uploadProfilePhoto']);
    });
    Route::get('/chat/unread-count', [\App\Http\Controllers\Api\V1\ChatApiController::class, 'unreadCount'])->name('chat.unread');


    /*
    |--------------------------------------------------------------------------
    | CHAT (MESSAGING)
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | CUSTOMER PORTAL
    |--------------------------------------------------------------------------
    */
    Route::get('/customer-portal', [CustomerPortalController::class, 'dashboard'])
        ->name('customer.portal.dashboard');

    Route::get('/customer-portal/trips', [CustomerPortalController::class, 'trips'])
        ->name('customer.portal.trips');

    Route::get('/customer-portal/service-routes/{route}/stops', [\App\Http\Controllers\CustomerPortalController::class, 'stops'])->name('customer.portal.dashboard.stops');
    Route::get('/customer-portal/service-routes/{route}/stops/export', [\App\Http\Controllers\CustomerPortalController::class, 'exportStops'])->name('customer.portal.dashboard.stops.export');
    
    // Portal Documents
    Route::get('/customer-portal/company-documents', [\App\Http\Controllers\CustomerPortalController::class, 'companyDocuments'])->name('customer.portal.company-documents');
    Route::get('/customer-portal/service-routes/{route}/documents', [\App\Http\Controllers\CustomerPortalController::class, 'documents'])->name('customer.portal.documents');

    /*
    |--------------------------------------------------------------------------
    | VEHICLE EXTRA
    |--------------------------------------------------------------------------
    */
    Route::get('/vehicles/export/excel', [VehicleController::class, 'exportExcel'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.export.excel');

    Route::get('/vehicles/export/pdf', [VehicleController::class, 'exportPdf'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.export.pdf');

    // Bakım planları: araç başına yağ bakımı ve alt yağlama km aralığı
    Route::get('/vehicles/bakim-planlari', [MaintenanceController::class, 'plans'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.plans');
    Route::post('/vehicles/bakim-planlari', [MaintenanceController::class, 'savePlans'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.plans.store');

    Route::get('/ara', \App\Http\Controllers\GlobalSearchController::class)->middleware('throttle:120,1')->name('search');

    Route::get('/vehicles/import/template', [VehicleController::class, 'downloadTemplate'])
        ->middleware('permission:vehicles.create')
        ->name('vehicles.import.template');

    Route::post('/vehicles/import', [VehicleController::class, 'import'])
        ->middleware('permission:vehicles.create')
        ->name('vehicles.import');

    Route::post('/vehicles/{vehicle}/images', [VehicleController::class, 'uploadImage'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.images.store');

    Route::controller(\App\Http\Controllers\VehiclePhotoController::class)->middleware('permission:vehicles.view')->whereNumber(['vehicle', 'image', 'link'])->group(function () {
        Route::get('/vehicles/{vehicle}/images/{image}/kucuk', 'thumb')->name('vehicles.images.thumb');
        Route::post('/vehicles/{vehicle}/photo-links', 'createLink')->name('vehicles.photo-links.store');
        Route::delete('/vehicles/{vehicle}/photo-links/{link}', 'revokeLink')->name('vehicles.photo-links.destroy');
    });

    Route::patch('/vehicles/{vehicle}/images/{image}/featured', [VehicleController::class, 'setFeaturedImage'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.images.featured');

    Route::delete('/vehicles/{vehicle}/images/{image}', [VehicleController::class, 'deleteImage'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.images.destroy');

    Route::middleware('permission:vehicles.view')->controller(\App\Http\Controllers\VehicleDocumentController::class)->group(function () {
        Route::post('/vehicles/{vehicle}/documents', 'store')->name('vehicles.documents.store');
        Route::post('/vehicles/{vehicle}/documents/mail', 'mail')->middleware('throttle:20,1')->name('vehicles.documents.mail');
        Route::put('/vehicles/{vehicle}/documents/{document}', 'update')->name('vehicles.documents.update');
        Route::get('/vehicles/{vehicle}/documents/{document}/file', 'file')->name('vehicles.documents.file');
    });

    Route::get('/vehicles/{id}/{section}/{format}', \App\Http\Controllers\VehicleReportController::class)->whereNumber('id')->whereIn('section', array_keys(\App\Http\Controllers\VehicleReportController::SECTIONS))->whereIn('format', ['excel', 'pdf'])
        ->middleware('permission:vehicles.view')->name('vehicles.report');

    Route::delete('/vehicles/{vehicle}/documents/{document}', [VehicleController::class, 'deleteDocument'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.documents.destroy');

    Route::get('/vehicles/{vehicle}/documents/download-zip', [VehicleController::class, 'downloadDocumentsZip'])
        ->middleware('permission:vehicles.view')
        ->name('vehicles.documents.zip');

    /*
    |--------------------------------------------------------------------------
    | DRIVER EXTRA
    |--------------------------------------------------------------------------
    */
    Route::get('/drivers/export/excel', \App\Http\Controllers\PersonnelExportController::class)
        ->middleware('permission:drivers.view')
        ->name('drivers.export.excel');

    Route::get('/drivers/import/template', [DriverController::class, 'downloadTemplate'])
        ->middleware('permission:drivers.create')
        ->name('drivers.import.template');

    Route::post('/drivers/import', [DriverController::class, 'importExcel'])
        ->middleware('permission:drivers.create')
        ->name('drivers.import');

    Route::post('/drivers/{driver}/documents', [DriverController::class, 'uploadDocument'])
        ->middleware('permission:drivers.view')
        ->name('drivers.documents.store');

    Route::post('/drivers/{driver}/crop-photo', [DriverController::class, 'cropPhoto'])
        ->middleware('permission:drivers.view')
        ->name('drivers.crop-photo');

    Route::delete('/drivers/{driver}/documents/{document}', [DriverController::class, 'deleteDocument'])
        ->middleware('permission:drivers.view')
        ->name('drivers.documents.destroy');

    Route::get('/drivers/{driver}/documents/download-zip', [DriverController::class, 'downloadDocumentsZip'])
        ->middleware('permission:drivers.view')
        ->name('drivers.documents.zip');

    /*
    |--------------------------------------------------------------------------
    | MAINTENANCES
    |--------------------------------------------------------------------------
    */
    Route::get('/maintenances/export/excel', [MaintenanceController::class, 'exportExcel'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.export.excel');

    Route::get('/maintenances/export/pdf', [MaintenanceController::class, 'exportPdf'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.export.pdf');

    Route::get('/maintenances/settings', [MaintenanceController::class, 'settings'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.settings');

    Route::post('/maintenances/settings/mechanics', [MaintenanceController::class, 'storeMechanic'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.mechanics.store');

    Route::put('/maintenances/settings/mechanics/{mechanic}', [MaintenanceController::class, 'updateMechanic'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.mechanics.update');

    Route::patch('/maintenances/settings/mechanics/{mechanic}/toggle', [MaintenanceController::class, 'toggleMechanic'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.mechanics.toggle');

    Route::delete('/maintenances/settings/mechanics/{mechanic}', [MaintenanceController::class, 'destroyMechanic'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.mechanics.destroy');

    Route::get('/maintenances/import/template', [MaintenanceController::class, 'downloadImportTemplate'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.import.template');

    Route::post('/maintenances/import', [MaintenanceController::class, 'importMaintenances'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.import');

    Route::post('/maintenances/bulk-delete', [MaintenanceController::class, 'bulkDelete'])
        ->middleware('permission:vehicles.view')
        ->name('maintenances.bulk-delete');

    Route::resource('maintenances', MaintenanceController::class)
        ->parameters(['maintenances' => 'maintenance'])
        ->middleware('permission:vehicles.view');

    /*
    |--------------------------------------------------------------------------
    | FUEL STATIONS
    |--------------------------------------------------------------------------
    */
    Route::get('/fuel-stations', [FuelStationController::class, 'index'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.index');

    Route::post('/fuel-stations', [FuelStationController::class, 'store'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.store');

    Route::put('/fuel-stations/{station}', [FuelStationController::class, 'update'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.update');

    /*
    |--------------------------------------------------------------------------
    | PAYMENTS
    |--------------------------------------------------------------------------
    */
    Route::post('/fuel-stations/payments', [FuelStationController::class, 'storePayment'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.payments.store');

    Route::get('/fuel-stations/calculate-debt', [FuelStationController::class, 'calculateDebt'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.calculate-debt');

    Route::get('/fuel-stations/payments/{payment}', [FuelStationController::class, 'showPayment'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.payments.show');

    Route::put('/fuel-stations/payments/{payment}', [FuelStationController::class, 'updatePayment'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.payments.update');

    Route::delete('/fuel-stations/payments/{payment}', [FuelStationController::class, 'destroyPayment'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.payments.destroy');

    /*
    |--------------------------------------------------------------------------
    | EXTRA
    |--------------------------------------------------------------------------
    */

    Route::post('/fuel-stations/payments/bulk', [FuelStationController::class, 'storeBulkPayment'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.payments.bulk');

    Route::get('/fuel-stations/{station}/statement', [FuelStationController::class, 'statement'])
        ->middleware('permission:fuels.view')
        ->name('fuel-stations.statement');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('activity-logs.index');

    /*
    |--------------------------------------------------------------------------
    | BACKUPS
    |--------------------------------------------------------------------------
    */
    Route::get('/backups', [\App\Http\Controllers\BackupController::class, 'index'])
        ->middleware('company_admin')->name('backups.index');
    Route::get('/backups/download/{file}', [\App\Http\Controllers\BackupController::class, 'download'])
        ->middleware('company_admin')->name('backups.download');
    Route::post('/backups/restore', [\App\Http\Controllers\BackupController::class, 'restore'])
        ->middleware('company_admin')->name('backups.restore');
    Route::post('/backups/run-now', [\App\Http\Controllers\BackupController::class, 'runNow'])
        ->middleware('company_admin')->name('backups.run-now');

    /*
    |--------------------------------------------------------------------------
    | TRAFFIC PENALTIES
    |--------------------------------------------------------------------------
    */
    Route::get('/traffic-penalties/export/excel', [TrafficPenaltyController::class, 'exportExcel'])
        ->middleware('permission:vehicles.view')
        ->name('traffic-penalties.export.excel');

    Route::get('/traffic-penalties/export/pdf', [TrafficPenaltyController::class, 'exportPdf'])
        ->middleware('permission:vehicles.view')
        ->name('traffic-penalties.export.pdf');

    Route::post('/traffic-penalties/{trafficPenalty}/quick-pay', [TrafficPenaltyController::class, 'quickPay'])
        ->middleware('permission:vehicles.view')
        ->name('traffic-penalties.quick-pay');

    Route::resource('traffic-penalties', TrafficPenaltyController::class)
        ->except(['show'])
        ->middleware('permission:vehicles.view');

    /*
    |--------------------------------------------------------------------------
    | RESOURCES
    |--------------------------------------------------------------------------
    */
    Route::get('/vehicles/costs', [VehicleController::class, 'costs'])->middleware('permission:financials.view')->name('vehicles.costs');
    Route::controller(\App\Http\Controllers\VehicleRecordController::class)->prefix('/vehicles/{vehicle}/records/{type}')->whereNumber(['vehicle', 'record'])->whereIn('type', ['tires', 'accidents'])->name('vehicles.records.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::put('/{record}', 'update')->name('update');
        Route::delete('/{record}', 'destroy')->name('destroy');
    });
    Route::controller(\App\Http\Controllers\TrashController::class)->prefix('/geri-donusum')->name('trash.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{item}', 'show')->whereNumber('item')->name('show');
        Route::post('/{item}/geri-getir', 'restore')->whereNumber('item')->name('restore');
    });
    Route::post('/vehicles/{vehicle}/assign-driver', [VehicleController::class, 'assignDriver'])
        ->middleware('permission:vehicles.edit')
        ->name('vehicles.assign-driver');

    Route::post('/vehicles/bulk-delete', [VehicleController::class, 'bulkDelete'])
        ->middleware('permission:vehicles.delete')
        ->name('vehicles.bulk-delete');

    Route::resource('vehicles', VehicleController::class)
        ->middleware('permission:vehicles.view');

    Route::resource('drivers', DriverController::class)
        ->middleware('permission:drivers.view');
    // Personel izinleri (yetki denetimi denetleyicide)
    Route::get('/leaves', [\App\Http\Controllers\LeaveController::class, 'index'])->name('leaves.index');
    Route::post('/leaves', [\App\Http\Controllers\LeaveController::class, 'store'])->name('leaves.store');
    Route::delete('/leaves/{leave}', [\App\Http\Controllers\LeaveController::class, 'destroy'])->name('leaves.destroy');

    // Müşteri ekstresi verisi (mobil ile aynı hesap)
    Route::get('/customers/{customer}/statement-data', [\App\Http\Controllers\Api\V1\CustomerStatementApiController::class, 'statement'])
        ->middleware('permission:customers.view')->name('customers.statement-data');

    Route::post('/drivers/{driver}/approve', [\App\Http\Controllers\DriverController::class, 'approve'])
        ->middleware(['auth', 'permission:drivers.edit'])
        ->name('drivers.approve');

    Route::post('/drivers/toggle-invite-link', [\App\Http\Controllers\DriverController::class, 'toggleInviteLink'])
        ->name('drivers.toggle-invite-link');

    Route::post('/drivers/{driver}/reject', [\App\Http\Controllers\DriverController::class, 'reject'])
        ->middleware(['auth', 'permission:drivers.delete'])
        ->name('drivers.reject');

    Route::post('drivers/{driver}/leave-work', [\App\Http\Controllers\DriverController::class, 'leaveWork'])->middleware('permission:drivers.edit')->name('drivers.leave-work');
    Route::post('drivers/{driver}/change-vehicle', [DriverController::class, 'changeVehicle'])->middleware('permission:drivers.edit')->name('drivers.change-vehicle');

    Route::get('/customers/{customer}/company-documents', [\App\Http\Controllers\CustomerCompanyDocumentController::class, 'index'])
        ->middleware('permission:customers.view')
        ->name('customers.company-documents.index');
    Route::post('/customers/{customer}/company-documents', [\App\Http\Controllers\CustomerCompanyDocumentController::class, 'store'])
        ->middleware('permission:customers.view')
        ->name('customers.company-documents.store');
    Route::post('/customers/{customer}/company-documents/import', [\App\Http\Controllers\CustomerCompanyDocumentController::class, 'importFromCompany'])
        ->middleware('permission:customers.view')
        ->name('customers.company-documents.import');
    Route::delete('/customers/{customer}/company-documents/{document}', [\App\Http\Controllers\CustomerCompanyDocumentController::class, 'destroy'])
        ->middleware('permission:customers.view')
        ->name('customers.company-documents.destroy');

    // Güzergah Araç/Şoför Evrakları
    Route::get('/customers/{customer}/service-routes/{route}/documents', [\App\Http\Controllers\CustomerRouteDocumentController::class, 'index'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.documents.index');
    Route::post('/customers/{customer}/service-routes/{route}/documents', [\App\Http\Controllers\CustomerRouteDocumentController::class, 'store'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.documents.store');
    Route::post('/customers/{customer}/service-routes/{route}/documents/import', [\App\Http\Controllers\CustomerRouteDocumentController::class, 'importFromSource'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.documents.import');
    Route::delete('/customers/{customer}/service-routes/{route}/documents/{document}', [\App\Http\Controllers\CustomerRouteDocumentController::class, 'destroy'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.documents.destroy');

    // Ortak Girişimler
    Route::post('/customers/{customer}/joint-ventures', [\App\Http\Controllers\CustomerJointVentureController::class, 'store'])
        ->middleware('permission:customers.edit')
        ->name('customers.joint-ventures.store');
    Route::put('/customers/{customer}/joint-ventures/{jointVenture}', [\App\Http\Controllers\CustomerJointVentureController::class, 'update'])
        ->middleware('permission:customers.edit')
        ->name('customers.joint-ventures.update');
    Route::delete('/customers/{customer}/joint-ventures/{jointVenture}', [\App\Http\Controllers\CustomerJointVentureController::class, 'destroy'])
        ->middleware('permission:customers.delete')
        ->name('customers.joint-ventures.destroy');

    Route::resource('customers', CustomerController::class)
        ->middleware('permission:customers.view');

    Route::post('/customers/{customer}/contracts', [CustomerContractController::class, 'store'])
        ->middleware('permission:customers.view')
        ->name('customers.contracts.store');

    Route::delete('/customers/{customer}/contracts/{contract}', [CustomerContractController::class, 'destroy'])
        ->middleware('permission:customers.view')
        ->name('customers.contracts.destroy');

    Route::post('/customers/{customer}/portal-users', [CustomerPortalUserController::class, 'store'])
        ->middleware('permission:customers.view')
        ->name('customers.portal-users.store');

    Route::put('/customers/{customer}/portal-users/{portalUser}', [CustomerPortalUserController::class, 'update'])
        ->middleware('permission:customers.view')
        ->name('customers.portal-users.update');

    Route::patch('/customers/{customer}/portal-users/{portalUser}/toggle-status', [CustomerPortalUserController::class, 'toggleStatus'])
        ->middleware('permission:customers.view')
        ->name('customers.portal-users.toggle-status');

    Route::delete('/customers/{customer}/portal-users/{portalUser}', [CustomerPortalUserController::class, 'destroy'])
        ->middleware('permission:customers.view')
        ->name('customers.portal-users.destroy');

    Route::post('/customers/{customer}/service-routes', [CustomerServiceRouteController::class, 'store'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.store');

    Route::put('/customers/{customer}/service-routes/{serviceRoute}', [CustomerServiceRouteController::class, 'update'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.update');

    Route::patch('/customers/{customer}/service-routes/{serviceRoute}/toggle-status', [CustomerServiceRouteController::class, 'toggleStatus'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.toggle-status');

    Route::delete('/customers/{customer}/service-routes/{serviceRoute}', [CustomerServiceRouteController::class, 'destroy'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.destroy');

    Route::get('/customers/{customer}/service-routes/{route}/stops', [\App\Http\Controllers\CustomerServiceRouteStopController::class, 'index'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.stops.index');
    Route::post('/customers/{customer}/service-routes/{route}/stops', [\App\Http\Controllers\CustomerServiceRouteStopController::class, 'store'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.stops.store');
    Route::post('/customers/{customer}/service-routes/{route}/stops/import', [\App\Http\Controllers\CustomerServiceRouteStopController::class, 'import'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.stops.import');
    Route::get('/customers/{customer}/service-routes/{route}/stops/export', [\App\Http\Controllers\CustomerServiceRouteStopController::class, 'export'])
        ->middleware('permission:customers.view')
        ->name('customers.service-routes.stops.export');

    Route::resource('service-routes', ServiceRouteController::class)
        ->middleware('permission:service_routes.view');

    Route::resource('route-stops', RouteStopController::class)
        ->middleware('permission:route_stops.view');

    /*
    |--------------------------------------------------------------------------
    | TRIPS
    |--------------------------------------------------------------------------
    */
    Route::post('/trips/upsert-cell', [TripController::class, 'upsertCell'])
        ->middleware('permission:trips.view')
        ->name('trips.upsert-cell');

    Route::resource('trips', TripController::class)
        ->middleware('permission:trips.view');

    Route::get('/payrolls/bulk-report', [PayrollController::class, 'bulkReport'])->name('payrolls.bulk-report');
    Route::post('/payrolls/toggle-lock', [PayrollController::class, 'toggleLock'])->name('payrolls.toggle-lock');
    Route::get('/payrolls/print/{driver}/{period}', [PayrollController::class, 'printSingle'])->name('payrolls.print');
    Route::get('/payrolls/report/{driver}/{period}', [PayrollController::class, 'showReport'])->name('payrolls.report');
    Route::post('/payrolls/bulk-store', [PayrollController::class, 'bulkStore'])->name('payrolls.bulk-store');
    Route::post('/payrolls/update-single', [PayrollController::class, 'updateSingle'])->name('payrolls.update-single');
    Route::get('/payrolls/settings', [PayrollController::class, 'settings'])->name('payrolls.settings');
    Route::post('/payrolls/settings/toggle-fixed-salary', [PayrollController::class, 'toggleFixedSalary'])->name('payrolls.settings.toggle-fixed-salary');
    Route::post('/payrolls/settings/upload-logo', [PayrollController::class, 'uploadLogo'])->name('payrolls.settings.upload-logo');
    Route::delete('/payrolls/settings/remove-logo', [PayrollController::class, 'removeLogo'])->name('payrolls.settings.remove-logo');

    Route::get('/vehicles/admin/fast-photo-upload', [VehicleController::class, 'adminFastPhotoUpload'])->name('vehicles.admin.fast-photo-upload');

    // Destek Masası (Tenant)
    Route::get('/support-tickets', [\App\Http\Controllers\SupportTicketController::class, 'index'])->name('support-tickets.index');
    Route::get('/support-tickets/create', [\App\Http\Controllers\SupportTicketController::class, 'create'])->name('support-tickets.create');
    Route::post('/support-tickets', [\App\Http\Controllers\SupportTicketController::class, 'store'])->name('support-tickets.store');
    Route::get('/support-tickets/{supportTicket}', [\App\Http\Controllers\SupportTicketController::class, 'show'])->name('support-tickets.show');
    Route::post('/support-tickets/{supportTicket}/reply', [\App\Http\Controllers\SupportTicketController::class, 'reply'])->name('support-tickets.reply');

    Route::resource('payrolls', PayrollController::class)
        ->middleware('permission:payrolls.view');

    Route::resource('expenses', ExpenseController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('permission:expenses.view');

    Route::resource('documents', DocumentController::class)
        ->except(['show'])
        ->middleware('permission:documents.view');

    Route::resource('fuels', FuelController::class)
        ->middleware('permission:fuels.view');

    Route::post('/fuels/import', [FuelController::class, 'import'])
        ->middleware('permission:fuels.create')
        ->name('fuels.import');

    Route::resource('company-users', CompanyUserController::class)
        ->parameters(['company-users' => 'companyUser'])
        ->middleware('permission:company_users.view');

    /*
    |--------------------------------------------------------------------------
    | COMPANY DOCUMENTS
    |--------------------------------------------------------------------------
    */
    Route::post('/company-documents/bulk-delete', [\App\Http\Controllers\CompanyDocumentController::class, 'bulkDelete'])
        ->middleware('permission:company_documents.delete')
        ->name('company-documents.bulk-delete');

    Route::get('/company-documents/download-zip', [\App\Http\Controllers\CompanyDocumentController::class, 'downloadZip'])
        ->middleware('permission:company_documents.view')
        ->name('company-documents.zip');

    Route::resource('company-documents', \App\Http\Controllers\CompanyDocumentController::class)
        ->only(['index', 'store', 'destroy'])
        ->middleware('permission:company_documents.view');

    /*
    |--------------------------------------------------------------------------
    | TENDERS (İHALELER)
    |--------------------------------------------------------------------------
    */
    Route::resource('tenders', \App\Http\Controllers\TenderController::class);
    Route::post('tenders/{tender}/records', [\App\Http\Controllers\TenderRecordController::class, 'store'])->name('tenders.records.store');
    Route::put('tenders/{tender}/records/{record}', [\App\Http\Controllers\TenderRecordController::class, 'update'])->name('tenders.records.update');
    Route::delete('tenders/{tender}/records/{record}', [\App\Http\Controllers\TenderRecordController::class, 'destroy'])->name('tenders.records.destroy');

    /*
    |--------------------------------------------------------------------------
    | REPORTS
    |--------------------------------------------------------------------------
    */
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');

    Route::get('/reports/trips-csv', [ReportController::class, 'exportTripsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.trips.csv');

    Route::get('/reports/payrolls-csv', [ReportController::class, 'exportPayrollsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.payrolls.csv');

    Route::get('/reports/fuels-csv', [ReportController::class, 'exportFuelsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.fuels.csv');

    Route::get('/reports/documents-csv', [ReportController::class, 'exportDocumentsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.documents.csv');

    /*
    |--------------------------------------------------------------------------
    | SETTINGS
    |--------------------------------------------------------------------------
    */
    Route::get('/company-settings', [CompanySettingsController::class, 'edit'])
        ->name('company-settings.edit');

    Route::put('/company-settings', [CompanySettingsController::class, 'update'])
        ->name('company-settings.update');

    Route::middleware('company_admin')->controller(\App\Http\Controllers\MailSettingsController::class)->group(function () {
        Route::get('/company-settings/mail', 'edit')->name('company-settings.mail');
        Route::put('/company-settings/mail', 'update')->name('company-settings.mail.update');
        Route::post('/company-settings/mail/test', 'test')->middleware('throttle:10,1')->name('company-settings.mail.test');
        Route::get('/company-settings/mail/preview', 'preview')->name('company-settings.mail.preview');
    });
    Route::get('/scanner/setup', \App\Http\Controllers\ScannerSetupController::class)->name('scanner.setup');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::resource('payrolls', PayrollController::class)
        ->middleware('permission:payrolls.view');

    Route::resource('documents', DocumentController::class)
        ->except(['show'])
        ->middleware('permission:documents.view');

    Route::resource('fuels', FuelController::class)
        ->middleware('permission:fuels.view');

    Route::get('/fuels/import/template', [FuelController::class, 'downloadTemplate'])
        ->middleware('permission:fuels.create')
        ->name('fuels.import.template');

    Route::post('/fuels/import', [FuelController::class, 'import'])
        ->middleware('permission:fuels.create')
        ->name('fuels.import');

    Route::get('/fuels-settings/consumption', [FuelController::class, 'consumptionSettings'])
        ->middleware('permission:fuels.edit')
        ->name('fuels.consumption-settings');
        
    Route::post('/fuels-settings/consumption', [FuelController::class, 'saveConsumptionSettings'])
        ->middleware('permission:fuels.edit')
        ->name('fuels.consumption-settings.save');

    Route::resource('company-users', CompanyUserController::class)
        ->parameters(['company-users' => 'companyUser'])
        ->middleware('permission:company_users.view');

    /*
    |--------------------------------------------------------------------------
    | REPORTS
    |--------------------------------------------------------------------------
    */
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');

    Route::get('/reports/trips-csv', [ReportController::class, 'exportTripsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.trips.csv');

    Route::get('/reports/payrolls-csv', [ReportController::class, 'exportPayrollsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.payrolls.csv');

    Route::get('/reports/fuels-csv', [ReportController::class, 'exportFuelsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.fuels.csv');

    Route::get('/reports/documents-csv', [ReportController::class, 'exportDocumentsCsv'])
        ->middleware('permission:reports.view')
        ->name('reports.documents.csv');

    /*
    |--------------------------------------------------------------------------
    | SETTINGS
    |--------------------------------------------------------------------------
    */
    Route::get('/company-settings', [CompanySettingsController::class, 'edit'])
        ->name('company-settings.edit');

    Route::put('/company-settings', [CompanySettingsController::class, 'update'])
        ->name('company-settings.update');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::get('/support', function () {
        return view('support');
    })->name('support');

    // PilotCell
    Route::get('/pilotcell/location/latest/{tripId}', [\App\Http\Controllers\Api\V1\PilotCellLocationApiController::class, 'latest'])
        ->middleware('permission:pilotcell.view');
    Route::get('/pilotcell', [\App\Http\Controllers\PilotCellController::class, 'dashboard'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.dashboard');

    Route::get('/pilotcell/school/{id}', [\App\Http\Controllers\PilotCellController::class, 'school'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school');

    Route::post('/pilotcell/school/{id}/routes', [\App\Http\Controllers\PilotCellController::class, 'storeRoute'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.store');

    Route::put('/pilotcell/school/{school_id}/routes/{route_id}', [\App\Http\Controllers\PilotCellController::class, 'updateRoute'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.update');

    Route::delete('/pilotcell/school/{school_id}/routes/{route_id}', [\App\Http\Controllers\PilotCellController::class, 'destroyRoute'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.destroy');

    Route::get('/pilotcell/school/{school_id}/routes/{route_id}', [\App\Http\Controllers\PilotCellController::class, 'routeDetails'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.show');

    Route::get('/pilotcell/school/{school_id}/routes/{route_id}/users', [\App\Http\Controllers\PilotCellController::class, 'routeUsers'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.users');

    Route::post('/pilotcell/school/{school_id}/routes/{route_id}/users', [\App\Http\Controllers\PilotCellController::class, 'storeRouteUser'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.users.store');

    Route::put('/pilotcell/school/{school_id}/routes/{route_id}/users/{user_id}', [\App\Http\Controllers\PilotCellController::class, 'updateRouteUser'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.users.update');

    Route::delete('/pilotcell/school/{school_id}/routes/{route_id}/users/{user_id}', [\App\Http\Controllers\PilotCellController::class, 'destroyRouteUser'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.users.destroy');

    Route::post('/pilotcell/school/{school_id}/routes/{route_id}/students', [\App\Http\Controllers\PilotCellController::class, 'storeStudent'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.store');

    Route::put('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}', [\App\Http\Controllers\PilotCellController::class, 'updateStudent'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.update');

    Route::delete('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}', [\App\Http\Controllers\PilotCellController::class, 'destroyStudent'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.destroy');

    Route::get('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}', [\App\Http\Controllers\PilotCellController::class, 'studentDetails'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.show');

    Route::post('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}/debts', [\App\Http\Controllers\PilotCellController::class, 'storeDebts'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.debts.store');

    Route::post('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}/debts/{debt_id}/payment', [\App\Http\Controllers\PilotCellController::class, 'updateDebtPayment'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.debts.payment');

    Route::delete('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}/debts/{debt_id}', [\App\Http\Controllers\PilotCellController::class, 'destroyDebt'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.debts.destroy');

    Route::get('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}/users', [\App\Http\Controllers\PilotCellController::class, 'studentUsers'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.users');

    Route::post('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}/users', [\App\Http\Controllers\PilotCellController::class, 'storeStudentUser'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.users.store');

    Route::put('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}/users/{user_id}', [\App\Http\Controllers\PilotCellController::class, 'updateStudentUser'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.users.update');

    Route::delete('/pilotcell/school/{school_id}/routes/{route_id}/students/{student_id}/users/{user_id}', [\App\Http\Controllers\PilotCellController::class, 'destroyStudentUser'])
        ->middleware(['auth', 'permission:pilotcell.view'])
        ->name('pilotcell.school.routes.students.users.destroy');

    // Paylaşımlı Geçmiş Kayıt Linki Üretme
    Route::post('/vehicle-tracking/share', [SharedPlaybackController::class, 'generateLink'])->name('vehicle.tracking.share');
});

// Paylaşımlı Geçmiş Kayıt (Misafir Ekranı)
Route::get('/share/v/{uuid}', [SharedPlaybackController::class, 'showGuestView'])->name('share.playback.guest');

// Driver Invite Public Routes
Route::get('/invite/driver/{token}', [\App\Http\Controllers\DriverInviteController::class, 'show'])->name('invite.driver.show');
Route::post('/invite/driver/{token}', [\App\Http\Controllers\DriverInviteController::class, 'store'])->name('invite.driver.store');

// Temporary migration route for cPanel without terminal
require __DIR__ . '/auth.php';

/*
|--------------------------------------------------------------------------
| LİSANS SÜRESİ DOLDU SAYFASI
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->get('/license-expired', function () {
    return view('license-expired');
})->name('license.expired');

/*
|--------------------------------------------------------------------------
| SUPER ADMIN PANELİ
|--------------------------------------------------------------------------
*/
Route::prefix('super-admin')
    ->middleware(['auth', 'super_admin'])
    ->name('super-admin.')
    ->group(function () {

        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])
            ->name('dashboard');

        // Yeni firma açma ve veriyi kalıcı silen firma silme kapalı
        Route::resource('companies', SuperAdminCompanyController::class)->except(['create', 'store', 'destroy']);

        Route::post('/companies/{company}/users', [SuperAdminCompanyController::class, 'storeUser'])
            ->name('companies.users.store');

        Route::post('/companies/{company}/impersonate', [SuperAdminCompanyController::class, 'impersonate'])
            ->name('companies.impersonate');

        Route::put('/companies/{company}/modules', [SuperAdminCompanyController::class, 'updateModules'])
            ->name('companies.modules.update');

        Route::put('/users/{user}/password', [SuperAdminCompanyController::class, 'updateUserPassword'])
            ->name('users.password.update');

        // Global Settings
        Route::get('/settings', [\App\Http\Controllers\SuperAdmin\SettingController::class, 'index'])
            ->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\SuperAdmin\SettingController::class, 'update'])
            ->name('settings.update');

        // Global Logs
        Route::get('/logs', [\App\Http\Controllers\SuperAdmin\ActivityLogController::class, 'index'])
            ->name('logs.index');

        // Super Admin Support Tickets
        Route::get('/support-tickets', [\App\Http\Controllers\SuperAdmin\SupportTicketController::class, 'index'])
            ->name('support-tickets.index');
        Route::get('/support-tickets/{supportTicket}', [\App\Http\Controllers\SuperAdmin\SupportTicketController::class, 'show'])
            ->name('support-tickets.show');
        Route::post('/support-tickets/{supportTicket}/reply', [\App\Http\Controllers\SuperAdmin\SupportTicketController::class, 'reply'])
            ->name('support-tickets.reply');
    });

