<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\DatVeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LichChayController;
use App\Http\Controllers\NoiDungController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TuyenController;
use App\Http\Controllers\VnpayController;
use App\Http\Controllers\VnpayRefundController;
use Illuminate\Support\Facades\Route;

// VNPAY calls IPN server-to-server without browser login/session. GET is specified by VNPAY.
Route::get('/payment/vnpay/ipn', [VnpayController::class, 'ipn'])->name('vnpay.ipn');

Route::middleware('active')->group(function () {
    Route::get('/account/recovery-code', [PasswordResetController::class, 'show'])->name('recovery.show');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/detail/{id}', [HomeController::class, 'detail'])->whereNumber('id')->name('trip.detail');
    Route::get('/detail/{id}/seats', [HomeController::class, 'seats'])->whereNumber('id')->name('trip.seats');
    Route::get('/news', [NoiDungController::class, 'news'])->name('news.index');
    Route::get('/news/{id}', [NoiDungController::class, 'article'])->whereNumber('id')->name('news.show');
    Route::get('/contact', [NoiDungController::class, 'contact'])->name('contact');
    Route::post('/contact', [NoiDungController::class, 'saveContact'])->middleware('throttle:5,1')->name('contact.store');
    Route::get('/partner', [NoiDungController::class, 'partner'])->name('partner');
    Route::post('/partner', [NoiDungController::class, 'savePartner'])->middleware('throttle:5,1')->name('partner.store');
    Route::middleware('guest')->group(function () {
        Route::get('/account/login', [AccountController::class, 'login'])->name('login');
        Route::post('/account/login', [AccountController::class, 'doLogin'])->middleware('throttle:10,1')->name('login.store');
        Route::get('/account/register', [AccountController::class, 'register'])->name('register');
        Route::post('/account/register', [AccountController::class, 'doRegister'])->middleware('throttle:5,1')->name('register.store');
        Route::get('/account/forgot-password', [PasswordResetController::class, 'forgot'])->name('password.request');
        Route::post('/account/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
        Route::get('/account/reset-password', fn () => redirect()->route('password.request'));
    });
    Route::middleware('auth')->group(function () {
        Route::post('/account/logout', [AccountController::class, 'logout'])->name('logout');
        Route::post('/account/recovery-code', [PasswordResetController::class, 'regenerate'])->middleware('throttle:5,1')->name('recovery.regenerate');
        Route::get('/account/profile', [AccountController::class, 'profile'])->name('profile');
        Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::post('/book', [DatVeController::class, 'book'])->middleware('throttle:10,1')->name('booking.store');
        Route::get('/payment/vnpay/return', [VnpayController::class, 'returned'])->name('vnpay.return');
        Route::get('/payment/vnpay/check/{id}', [VnpayController::class, 'check'])->whereNumber('id')->name('vnpay.check');
        Route::post('/payment/vnpay/query/{id}', [VnpayController::class, 'query'])->whereNumber('id')->middleware('throttle:6,1')->name('vnpay.query');
        Route::get('/payment/vnpay/status/{id}', [VnpayController::class, 'status'])->whereNumber('id')->name('vnpay.status');
        Route::get('/payment', [DatVeController::class, 'payment'])->name('payment');
        Route::post('/payment', [DatVeController::class, 'pay'])->name('payment.store');
        Route::get('/payment/success', [DatVeController::class, 'success'])->name('payment.success');
        Route::get('/tickets/{id}/print', [DatVeController::class, 'printTicket'])->whereNumber('id')->name('tickets.print');
        Route::get('/tickets', [DatVeController::class, 'index'])->name('tickets.index');
        Route::post('/tickets/{id}/cancel', [DatVeController::class, 'cancel'])->whereNumber('id')->name('tickets.cancel');
        Route::middleware('role:Admin,Staff')->group(function () {
            Route::get('/operations/trips/{id}/passengers', [OperationsController::class, 'manifest'])->whereNumber('id')->name('operations.manifest');
            Route::post('/operations/trips/{id}/board', [OperationsController::class, 'board'])->whereNumber('id')->middleware(['role:Staff', 'throttle:30,1'])->name('operations.board');
            Route::get('/tuyen', [TuyenController::class, 'index'])->name('tuyen.index');
            Route::get('/lichchay', [LichChayController::class, 'index'])->name('lichchay.index');
            Route::middleware('role:Admin')->group(function () {
                Route::resource('tuyen', TuyenController::class)->except(['index', 'show'])->parameters(['tuyen' => 'id'])->whereNumber('id');
                Route::resource('lichchay', LichChayController::class)->except(['index', 'show'])->parameters(['lichchay' => 'id'])->whereNumber('id');
            });
        });
        Route::middleware('role:Admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/buses', [OperationsController::class, 'buses'])->name('buses');
            Route::get('/buses/create', [OperationsController::class, 'createBus'])->name('buses.create');
            Route::post('/buses', [OperationsController::class, 'storeBus'])->name('buses.store');
            Route::get('/buses/{id}/edit', [OperationsController::class, 'editBus'])->whereNumber('id')->name('buses.edit');
            Route::put('/buses/{id}', [OperationsController::class, 'updateBus'])->whereNumber('id')->name('buses.update');
            Route::get('/points', [OperationsController::class, 'points'])->name('points');
            Route::get('/points/create', [OperationsController::class, 'createPoint'])->name('points.create');
            Route::post('/points', [OperationsController::class, 'storePoint'])->name('points.store');
            Route::get('/points/{id}/edit', [OperationsController::class, 'editPoint'])->whereNumber('id')->name('points.edit');
            Route::put('/points/{id}', [OperationsController::class, 'updatePoint'])->whereNumber('id')->name('points.update');
            Route::get('/reports', [StatisticsController::class, 'index'])->name('reports');
            Route::get('/contacts', [OperationsController::class, 'contacts'])->name('contacts');
            Route::put('/contacts/{id}', [OperationsController::class, 'updateContact'])->whereNumber('id')->name('contacts.update');
            Route::resource('news', AdminNewsController::class)->except('show')->parameters(['news' => 'id'])->whereNumber('id');
            Route::get('/vnpay', [VnpayController::class, 'admin'])->name('vnpay');
            Route::get('/vnpay/{id}', [VnpayRefundController::class, 'show'])->whereNumber('id')->name('vnpay.show');
            Route::post('/vnpay/{id}/case', [VnpayRefundController::class, 'update'])->whereNumber('id')->name('vnpay.case');
            Route::post('/vnpay/{id}/refund', [VnpayRefundController::class, 'send'])->whereNumber('id')->middleware('throttle:6,1')->name('vnpay.refund');
            Route::post('/vnpay/{id}/refund/check', [VnpayRefundController::class, 'check'])->whereNumber('id')->middleware('throttle:6,1')->name('vnpay.refund.check');
            Route::get('/', [AdminController::class, 'index'])->name('dashboard');
            Route::get('/users', [AdminController::class, 'users'])->name('users');
            Route::get('/users/create-staff', [AdminController::class, 'createStaff'])->name('users.staff.create');
            Route::post('/users/staff', [AdminController::class, 'storeStaff'])->middleware('throttle:10,1')->name('users.staff.store');
            Route::post('/users/{id}/toggle', [AdminController::class, 'toggle'])->whereNumber('id')->name('users.toggle');
            Route::post('/users/{id}/role', [AdminController::class, 'role'])->whereNumber('id')->name('users.role');
        });
    });
});

// NoSQL extensions. Actor identity is always taken from the Laravel session.
Route::middleware(['active', 'auth'])->group(function () {
    Route::get('/recent-trips', [\App\Http\Controllers\CommunityController::class, 'recent'])->name('trips.recent');
    Route::post('/trips/{id}/reviews', [\App\Http\Controllers\CommunityController::class, 'review'])->whereNumber('id')->middleware('throttle:10,1')->name('reviews.store');
    Route::post('/news/{id}/comments', [\App\Http\Controllers\CommunityController::class, 'comment'])->whereNumber('id')->middleware('throttle:10,1')->name('comments.store');
    Route::put('/community/{kind}/{id}', [\App\Http\Controllers\CommunityController::class, 'update'])->where('kind', 'reviews|news_comments')->where('id', '[a-f0-9]{24}')->middleware('throttle:20,1')->name('community.update');
    Route::delete('/community/{kind}/{id}', [\App\Http\Controllers\CommunityController::class, 'destroy'])->where('kind', 'reviews|news_comments')->where('id', '[a-f0-9]{24}')->middleware('throttle:20,1')->name('community.destroy');
    Route::middleware('role:Admin')->group(function () {
        Route::get('/admin/nosql', [\App\Http\Controllers\AdminNoSqlController::class, 'index'])->name('admin.nosql');
        Route::get('/admin/activity', [\App\Http\Controllers\AdminNoSqlController::class, 'events'])->name('admin.activity');
    });
});

Route::middleware('active')->get('/journey-suggestions', [\App\Http\Controllers\NetworkController::class, 'index'])->name('journeys.index');
Route::middleware(['active', 'auth', 'role:Admin'])->group(function () {
    Route::get('/admin/network', [\App\Http\Controllers\NetworkController::class, 'admin'])->name('admin.network');
    Route::post('/admin/network/sync', [\App\Http\Controllers\NetworkController::class, 'sync'])->middleware('throttle:6,1')->name('admin.network.sync');
});
