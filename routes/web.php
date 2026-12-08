<?php

use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PrivacyController;
use Illuminate\Support\Facades\Route;

// client side
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/politika-privatnosti', PrivacyController::class)->name('privacy');

// client - korpa (ogranicen broj zahteva po IP adresi, da niko ne zatrpa server)
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/korpa', [CartController::class, 'index'])->name('cart.index');
    Route::get('/korpa/stanje', [CartController::class, 'state'])->name('cart.state');
    Route::post('/korpa', [CartController::class, 'store'])->name('cart.store');
    Route::delete('/korpa/{serviceId}', [CartController::class, 'destroy'])->name('cart.destroy')->where('serviceId', '[0-9]+');
});

// admin - prijava (samo za neprijavljene; prijavljen admin se vraca na kontrolnu tablu)
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.submit');
});

// admin - sve ostalo trazi prijavu. Neprijavljen korisnik se salje na admin.login
// (podeseno u bootstrap/app.php), a JSON zahtevi dobijaju 401.
// NOVE ADMIN RUTE DODAVATI ISKLJUCIVO UNUTAR OVE GRUPE.
Route::middleware('auth')->group(function () {
    Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // admin - kategorije
    Route::get('/admin/categories', [CategoryController::class, 'index'])->name('admin.categories.index');
    Route::get('/admin/categories/create', [CategoryController::class, 'create'])->name('admin.categories.create');
    Route::post('/admin/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::get('/admin/categories/{category}/edit', [CategoryController::class, 'edit'])->name('admin.categories.edit');
    Route::put('/admin/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
    Route::patch('/admin/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('admin.categories.toggle');
    Route::delete('/admin/categories/{category}', [CategoryController::class, 'destroy'])->name('admin.categories.destroy');

    // admin - usluge
    Route::get('/admin/services', [ServiceController::class, 'index'])->name('admin.services.index');
    Route::get('/admin/services/create', [ServiceController::class, 'create'])->name('admin.services.create');
    Route::post('/admin/services', [ServiceController::class, 'store'])->name('admin.services.store');
    Route::get('/admin/services/{service}/edit', [ServiceController::class, 'edit'])->name('admin.services.edit');
    Route::put('/admin/services/{service}', [ServiceController::class, 'update'])->name('admin.services.update');
    Route::patch('/admin/services/{service}/toggle', [ServiceController::class, 'toggle'])->name('admin.services.toggle');
    Route::delete('/admin/services/{service}', [ServiceController::class, 'destroy'])->name('admin.services.destroy');

    // admin - kalendar
    Route::get('/admin/calendar', [CalendarController::class, 'index'])->name('admin.calendar');
    Route::post('/admin/calendar/slots', [CalendarController::class, 'updateSlots'])->name('admin.calendar.slots');
    Route::post('/admin/calendar/day', [CalendarController::class, 'updateDay'])->name('admin.calendar.day');

    // admin - rezervacije
    Route::post('/admin/reservations', [ReservationController::class, 'store'])->name('admin.reservations.store');
    Route::post('/admin/reservations/{reservation}/approve', [ReservationController::class, 'approve'])->name('admin.reservations.approve');
    Route::post('/admin/reservations/{reservation}/reject', [ReservationController::class, 'reject'])->name('admin.reservations.reject');
    Route::post('/admin/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('admin.reservations.cancel');
});

// korpa klijent
Route::get('/korpa/termini', [AvailabilityController::class, 'month'])->middleware('throttle:60,1')->name('cart.slots');


// client - slanje zahteva
Route::post('/zakazivanje', [BookingController::class, 'store'])->middleware('throttle:6,10')->name('booking.store');
Route::get('/zahtev-primljen', [BookingController::class, 'done'])->name('booking.done');
