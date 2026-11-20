<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\ComplaintIndexController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CustomerRecordsIndexController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\InvoiceIndexController;
use App\Http\Controllers\Api\IssueIndexController;
use App\Http\Controllers\Api\NotificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API WiFiPay berhasil terhubung!',
    ]);
});

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/customer/dashboard', DashboardController::class)->name('customer.dashboard');
        Route::get('/invoices', InvoiceIndexController::class)
            ->name('invoices.index');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

        Route::middleware('role:pegawai,admin')->group(function () {
            Route::get('/customers', CustomerRecordsIndexController::class)->name('customers.index');
            Route::get('/customers/{customer}', [CustomerRecordsIndexController::class, 'show'])->name('customers.show');
            Route::get('/complaints', ComplaintIndexController::class)->name('complaints.index.compat');
            Route::get('/complaints/{complaint}', [ComplaintIndexController::class, 'show'])->name('complaints.show.compat');
            Route::match(['put', 'patch'], '/complaints/{complaint}/status', [ComplaintIndexController::class, 'updateStatus'])->name('complaints.status.compat');
            Route::get('/issues', IssueIndexController::class)->name('issues.index.compat');
            Route::get('/issues/{issue}', [IssueIndexController::class, 'show'])->name('issues.show.compat');
            Route::match(['put', 'patch'], '/issues/{issue}/status', [IssueIndexController::class, 'updateStatus'])->name('issues.status.compat');
        });

        Route::middleware('role:pelanggan')->prefix('customer')->name('customer.')->group(function () {
            Route::get('/profile', [CustomerController::class, 'profile'])->name('profile.show');
            Route::patch('/profile', [CustomerController::class, 'updateProfile'])->name('profile.update');
            Route::get('/bills', [CustomerController::class, 'bills'])->name('bills.index');
            Route::post('/bills/{payment}/payment', [CustomerController::class, 'submitPayment'])->name('bills.payment');

            Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
            Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
            Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');

            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
            Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        });

        Route::middleware('role:pegawai,admin')->prefix('employee')->name('employee.')->group(function () {
            Route::get('/dashboard', [EmployeeController::class, 'dashboard'])->name('dashboard');
            Route::get('/complaints', [EmployeeController::class, 'complaints'])->name('complaints.index');
            Route::get('/complaints/{complaint}', [EmployeeController::class, 'showComplaint'])->name('complaints.show');
            Route::match(['put', 'patch'], '/complaints/{complaint}/status', [EmployeeController::class, 'updateComplaintStatus'])->name('complaints.status');
            Route::get('/issues', [EmployeeController::class, 'issues'])->name('issues.index');
            Route::get('/issues/{issue}', [EmployeeController::class, 'showIssue'])->name('issues.show');
            Route::patch('/issues/{issue}/status', [EmployeeController::class, 'updateIssueStatus'])->name('issues.status');
            Route::get('/customers', [EmployeeController::class, 'customers'])->name('customers.index');
            Route::get('/customers/{customer}', [EmployeeController::class, 'showCustomer'])->name('customers.show');
            Route::get('/payments', [EmployeeController::class, 'payments'])->name('payments.index');
            Route::get('/payments/{payment}', [EmployeeController::class, 'showPayment'])
                ->whereNumber('payment')
                ->name('payments.show');
            Route::post('/payments/{payment}/cash-confirm', [EmployeeController::class, 'confirmCashPayment'])
                ->whereNumber('payment')
                ->name('payments.cash-confirm');
            Route::get('/visits', [EmployeeController::class, 'visits'])->name('visits.index');
            Route::get('/visits/{visit}', [EmployeeController::class, 'showVisit'])->name('visits.show');
            Route::get('/profile', [EmployeeController::class, 'profile'])->name('profile.show');
            Route::patch('/profile', [EmployeeController::class, 'updateProfile'])->name('profile.update');
            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
            Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        });

        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
            Route::get('/employees', [AdminController::class, 'employees'])->name('employees.index');
            Route::get('/customers', [AdminController::class, 'customers'])->name('customers.index');
            Route::post('/customers', [AdminController::class, 'storeCustomer'])->name('customers.store');
            Route::get('/customers/{customer}', [AdminController::class, 'showCustomer'])->name('customers.show');
            Route::match(['put', 'patch'], '/customers/{customer}', [AdminController::class, 'updateCustomer'])->name('customers.update');
            Route::delete('/customers/{customer}', [AdminController::class, 'destroyCustomer'])->name('customers.destroy');

            Route::get('/users', [AdminController::class, 'users'])->name('users.index');
            Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
            Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
            Route::match(['put', 'patch'], '/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
            Route::match(['put', 'patch'], '/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role');
            Route::match(['put', 'patch'], '/users/{user}/status', [AdminController::class, 'updateUserStatus'])->name('users.status');
            Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

            Route::get('/payments', [AdminController::class, 'payments'])->name('payments.index');
            Route::post('/payments', [AdminController::class, 'storePayment'])->name('payments.store');
            Route::get('/payments/{payment}', [AdminController::class, 'showPayment'])->name('payments.show');
            Route::match(['put', 'patch'], '/payments/{payment}', [AdminController::class, 'updatePayment'])->name('payments.update');
            Route::delete('/payments/{payment}', [AdminController::class, 'destroyPayment'])->name('payments.destroy');
            Route::post('/payments/{payment}/verify', [AdminController::class, 'verifyPayment'])->name('payments.verify');

            Route::get('/bills', [AdminController::class, 'payments'])->name('bills.index');
            Route::post('/bills', [AdminController::class, 'storePayment'])->name('bills.store');
            Route::get('/bills/{payment}', [AdminController::class, 'showPayment'])->name('bills.show');
            Route::match(['put', 'patch'], '/bills/{payment}', [AdminController::class, 'updatePayment'])->name('bills.update');
            Route::delete('/bills/{payment}', [AdminController::class, 'destroyPayment'])->name('bills.destroy');

            Route::get('/complaints', [AdminController::class, 'complaints'])->name('complaints.index');
            Route::get('/complaints/{complaint}', [AdminController::class, 'showComplaint'])->name('complaints.show');
            Route::patch('/complaints/{complaint}/status', [AdminController::class, 'updateComplaintStatus'])->name('complaints.status');

            Route::get('/issues', [AdminController::class, 'complaints'])->name('issues.index');
            Route::get('/issues/{complaint}', [AdminController::class, 'showComplaint'])->name('issues.show');
            Route::patch('/issues/{complaint}/status', [AdminController::class, 'updateComplaintStatus'])->name('issues.status');

            Route::get('/packages', [AdminController::class, 'packages'])->name('packages.index');
            Route::post('/packages', [AdminController::class, 'storePackage'])->name('packages.store');
            Route::get('/packages/{package}', [AdminController::class, 'showPackage'])->name('packages.show');
            Route::patch('/packages/{package}', [AdminController::class, 'updatePackage'])->name('packages.update');
            Route::delete('/packages/{package}', [AdminController::class, 'destroyPackage'])->name('packages.destroy');

            Route::get('/reports', [AdminController::class, 'report'])->name('reports.index');
            Route::get('/profile', [AdminController::class, 'profile'])->name('profile.show');
            Route::patch('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
            Route::patch('/profile/password', [AdminController::class, 'updatePassword'])->name('profile.password');
            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
            Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        });

        Route::middleware('role:admin')->group(function () {
            Route::get('/employees', [AdminController::class, 'employees'])->name('employees.index');
            Route::get('/users', [AdminController::class, 'users'])->name('users.index.compat');
            Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store.compat');
            Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show.compat');
            Route::match(['put', 'patch'], '/users/{user}', [AdminController::class, 'updateUser'])->name('users.update.compat');
            Route::match(['put', 'patch'], '/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role.compat');
            Route::match(['put', 'patch'], '/users/{user}/status', [AdminController::class, 'updateUserStatus'])->name('users.status.compat');
            Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy.compat');

            Route::get('/payments', [AdminController::class, 'payments'])->name('payments.index.compat');
            Route::post('/payments', [AdminController::class, 'storePayment'])->name('payments.store.compat');
            Route::get('/payments/{payment}', [AdminController::class, 'showPayment'])->name('payments.show.compat');
            Route::match(['put', 'patch'], '/payments/{payment}', [AdminController::class, 'updatePayment'])->name('payments.update.compat');
            Route::delete('/payments/{payment}', [AdminController::class, 'destroyPayment'])->name('payments.destroy.compat');
            Route::get('/bills', [AdminController::class, 'payments'])->name('bills.index.compat');
            Route::post('/bills', [AdminController::class, 'storePayment'])->name('bills.store.compat');
            Route::get('/bills/{payment}', [AdminController::class, 'showPayment'])->name('bills.show.compat');
            Route::match(['put', 'patch'], '/bills/{payment}', [AdminController::class, 'updatePayment'])->name('bills.update.compat');
            Route::delete('/bills/{payment}', [AdminController::class, 'destroyPayment'])->name('bills.destroy.compat');
            Route::post('/customers', [AdminController::class, 'storeCustomer'])->name('customers.store.compat');
            Route::match(['put', 'patch'], '/customers/{customer}', [AdminController::class, 'updateCustomer'])->name('customers.update.compat');
            Route::delete('/customers/{customer}', [AdminController::class, 'destroyCustomer'])->name('customers.destroy.compat');
        });
    });
});
