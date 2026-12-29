<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GcashAccountController;
use App\Http\Controllers\RecurringScheduleController;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\SalonSettingsController;
use App\Http\Controllers\StaffNotificationController;
use App\Http\Controllers\StaffScheduleController;
use App\Http\Controllers\UsersController;
use App\Models\SalonHour;
use App\Models\Service;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $services = Service::where('is_active', true)->orderBy('category')->get();

    return view('welcome', ['services' => $services, 'salonHours' => SalonHour::summary()]);
})->name('home');
Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->name('login.store');
Route::get('/register', [AuthController::class, 'register'])->name('register');
Route::post('/register', [AuthController::class, 'storeCustomer'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');
    Route::get('/appointments/{appointment}/payment-proof', [SalonController::class, 'paymentProof'])->name('appointments.payment-proof');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/services', [SalonController::class, 'services'])->name('services');
        Route::post('/services', [SalonController::class, 'storeService'])->name('services.store');
        Route::put('/services/{service}', [SalonController::class, 'updateService'])->name('services.update');
        Route::post('/services/{service}/archive', [SalonController::class, 'archiveService'])->name('services.archive');
        Route::post('/services/{service}/restore', [SalonController::class, 'restoreService'])->name('services.restore');
        Route::post('/services/{service}/image', [SalonController::class, 'updateServiceImage'])->name('services.image');
        Route::delete('/services/{service}/image', [SalonController::class, 'removeServiceImage'])->name('services.image.remove');
        Route::get('/staff', [SalonController::class, 'staff'])->name('staff');
        Route::post('/staff', [SalonController::class, 'storeStaff'])->name('staff.store');
        Route::put('/staff/{user}', [UsersController::class, 'update'])->name('staff.update');
        Route::post('/staff/{user}/archive', [UsersController::class, 'archive'])->name('staff.archive');
        Route::post('/staff/{user}/restore', [UsersController::class, 'restore'])->name('staff.restore');
        Route::post('/staff/{user}/image', [SalonController::class, 'updateStaffImage'])->name('staff.image');
        Route::delete('/staff/{user}/image', [SalonController::class, 'removeStaffImage'])->name('staff.image.remove');
        Route::get('/schedules', [StaffScheduleController::class, 'index'])->name('schedules');
        Route::put('/schedules/weekly/{user}', [StaffScheduleController::class, 'updateWeek'])->name('schedules.weekly');
        Route::post('/schedules/special-days', [StaffScheduleController::class, 'storeSpecialDay'])->name('schedules.special');
        Route::post('/schedules', [StaffScheduleController::class, 'store'])->name('schedules.store');
        Route::get('/recurring-schedules', [RecurringScheduleController::class, 'index'])->name('recurring-schedules.index');
        Route::get('/recurring-schedules/{recurringSchedule}', [RecurringScheduleController::class, 'show'])->name('recurring-schedules.show');
        Route::post('/recurring-schedules', [RecurringScheduleController::class, 'store'])->name('recurring-schedules.store');
        Route::put('/recurring-schedules/{recurringSchedule}', [RecurringScheduleController::class, 'update'])->name('recurring-schedules.update');
        Route::delete('/recurring-schedules/{recurringSchedule}', [RecurringScheduleController::class, 'destroy'])->name('recurring-schedules.destroy');
        Route::post('/recurring-schedules/{recurringSchedule}/toggle-exception', [RecurringScheduleController::class, 'toggleException'])->name('recurring-schedules.toggle-exception');
        Route::get('/recurring-schedules/week', [RecurringScheduleController::class, 'getWeekView'])->name('recurring-schedules.week');
        Route::get('/appointments', [SalonController::class, 'adminAppointments'])->name('appointments');
        Route::post('/appointments/{appointment}/status', [SalonController::class, 'updateAppointment'])->name('appointments.status');
        Route::post('/appointments/{appointment}/payment', [SalonController::class, 'verifyPayment'])->name('appointments.payment');
        Route::get('/gcash', [GcashAccountController::class, 'edit'])->name('gcash');
        Route::post('/gcash', [GcashAccountController::class, 'update'])->name('gcash.update');
        Route::get('/sales', [SalonController::class, 'sales'])->name('sales');
        Route::get('/settings', [SalonSettingsController::class, 'edit'])->name('settings');
        Route::put('/settings/hours', [SalonSettingsController::class, 'updateHours'])->name('settings.hours');
        Route::post('/settings/categories', [SalonSettingsController::class, 'storeCategory'])->name('settings.categories.store');
        Route::put('/settings/categories/{serviceCategory}', [SalonSettingsController::class, 'updateCategory'])->name('settings.categories.update');
        Route::delete('/settings/categories/{serviceCategory}', [SalonSettingsController::class, 'destroyCategory'])->name('settings.categories.destroy');
        Route::post('/settings/specialties', [SalonSettingsController::class, 'storeSpecialty'])->name('settings.specialties.store');
        Route::delete('/settings/specialties/{staffRole}', [SalonSettingsController::class, 'destroySpecialty'])->name('settings.specialties.destroy');
    });

    Route::prefix('staff')->name('staff.')->middleware('role:staff')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'staff'])->name('dashboard');
        Route::get('/appointments', [SalonController::class, 'staffAppointments'])->name('appointments');
        Route::get('/schedule', [StaffScheduleController::class, 'staffIndex'])->name('schedule');
        Route::post('/notifications/read/{appointment?}', [StaffNotificationController::class, 'read'])->name('notifications.read');
        Route::get('/sales', [SalonController::class, 'staffSales'])->name('sales');
    });

    Route::prefix('customer')->name('customer.')->middleware('role:customer')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'customer'])->name('dashboard');
        Route::get('/services', [SalonController::class, 'browseServices'])->name('services');
        Route::get('/book/{service_id?}', [SalonController::class, 'bookingForm'])->name('booking');
        Route::post('/book', [SalonController::class, 'book'])->name('booking.store');
        Route::post('/book/slots', [SalonController::class, 'availableSlots'])->name('booking.slots');
        Route::post('/book/hold', [SalonController::class, 'holdSlot'])->name('booking.hold');
        Route::post('/book/stylists', [SalonController::class, 'recommendedStylists'])->name('booking.stylists');
        Route::get('/appointments', [SalonController::class, 'customerAppointments'])->name('appointments');
        Route::post('/appointments/{appointment}/cancel', [SalonController::class, 'cancelCustomerAppointment'])->name('appointments.cancel');
        Route::post('/appointments/{appointment}/payment', [SalonController::class, 'resubmitPayment'])->name('appointments.payment');
    });
});
