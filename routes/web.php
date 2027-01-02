<?php

use App\Http\Controllers\AccountsReportController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\BusinessPageController;
use App\Http\Controllers\CashReconciliationController;
use App\Http\Controllers\ChartAccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\YarnQualityController;
use App\Http\Controllers\YearEndProfitDistributionController;
use App\Http\Middleware\CheckPageAccess;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Every page needs a login. CheckPageAccess then asks the user's role; a route it does not know is for the owner only.
Route::middleware(['auth', 'auth.session', CheckPageAccess::class])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/parties', [PartyController::class, 'index'])->name('parties.index');
    Route::get('/reports/year-end-profit-distribution', [YearEndProfitDistributionController::class, 'index'])->name('year-end.index');
    Route::post('/reports/year-end-profit-distribution/close', [YearEndProfitDistributionController::class, 'close'])->name('year-end.close');
    Route::post('/reports/year-end-profit-distribution/{yearEndClose}/reopen', [YearEndProfitDistributionController::class, 'reopen'])->name('year-end.reopen');
    Route::post('/accounts/chart-of-accounts', [ChartAccountController::class, 'store'])->name('chart-accounts.store');
    Route::put('/accounts/chart-of-accounts/{chartAccount}', [ChartAccountController::class, 'update'])->name('chart-accounts.update');
    Route::get('/accounts/yarn-skus', [YarnQualityController::class, 'index'])->name('yarn-qualities.index');
    Route::post('/accounts/yarn-skus', [YarnQualityController::class, 'store'])->name('yarn-qualities.store');
    Route::put('/accounts/yarn-skus/{yarnQuality}', [YarnQualityController::class, 'update'])->name('yarn-qualities.update');
    Route::post('/accounts/banks', [BankAccountController::class, 'store'])->name('banks.store');
    Route::get('/accounts/cash-reconciliation', [CashReconciliationController::class, 'index'])->name('cash-reconciliation.index');
    Route::post('/accounts/cash-reconciliation', [CashReconciliationController::class, 'store'])->name('cash-reconciliation.store');
    Route::post('/accounts/cash-reconciliation/opening', [CashReconciliationController::class, 'storeOpening'])->name('cash-reconciliation.opening.store');
    Route::put('/accounts/cash-reconciliation/opening', [CashReconciliationController::class, 'updateOpening'])->name('cash-reconciliation.opening.update');
    Route::get('/reports/accounts/{report}', [AccountsReportController::class, 'show'])->where('report', '[a-z0-9-]+')->name('accounts.report');
    Route::post('/reports/day-book/selected', [AccountsReportController::class, 'updateSelectedDayBookEntries'])->name('reports.day-book.selected');
    Route::post('/reports/day-book/{entry}/toggle-posted', [AccountsReportController::class, 'toggleDayBookPosted'])->name('reports.day-book.toggle-posted');
    Route::post('/reports/day-book/{entry}/confirm', [AccountsReportController::class, 'confirmDayBookEntry'])->middleware('throttle:5,1')->name('reports.day-book.confirm');
    Route::post('/reports/day-book/{entry}/complete', [AccountsReportController::class, 'completeDayBookEntry'])->name('reports.day-book.complete');
    Route::post('/parties', [PartyController::class, 'store'])->name('parties.store');
    Route::post('/parties/quick-create', [PartyController::class, 'quickStore'])->name('parties.quick-store');
    Route::post('/parties/brokerage-account', [PartyController::class, 'brokerageAccount'])->name('parties.brokerage-account');
    Route::put('/parties/{party}', [PartyController::class, 'update'])->name('parties.update');
    Route::delete('/parties/{party}', [PartyController::class, 'destroy'])->name('parties.destroy');
    Route::get('/business/{page}', [BusinessPageController::class, 'show'])->where('page', '[a-z0-9-]+')->name('business.page');
    Route::post('/business/{page}', [BusinessPageController::class, 'store'])->where('page', '[a-z0-9-]+')->name('business.store');
    Route::put('/business/{page}/{entry}', [BusinessPageController::class, 'update'])->where('page', '[a-z0-9-]+')->name('business.update');
    Route::delete('/business/{page}/{entry}', [BusinessPageController::class, 'destroy'])->where('page', '[a-z0-9-]+')->name('business.destroy');

    // Owner only
    Route::get('/users-and-roles', [UserController::class, 'index'])->name('users.index');
    Route::post('/users-and-roles/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users-and-roles/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users-and-roles/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users-and-roles/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/users-and-roles/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/users-and-roles/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
});
