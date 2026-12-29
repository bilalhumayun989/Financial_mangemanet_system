<?php

use App\Http\Controllers\AccountsReportController;
use App\Http\Controllers\BusinessPageController;
use App\Http\Controllers\ChartAccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\YarnQualityController;
use App\Http\Controllers\YearEndProfitDistributionController;
use Illuminate\Support\Facades\Route;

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
