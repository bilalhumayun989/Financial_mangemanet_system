<?php

use App\Http\Controllers\PartyController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('dashboard'))->name('dashboard');
Route::get('/parties', [PartyController::class, 'index'])->name('parties.index');
Route::post('/parties', [PartyController::class, 'store'])->name('parties.store');
Route::put('/parties/{party}', [PartyController::class, 'update'])->name('parties.update');
Route::delete('/parties/{party}', [PartyController::class, 'destroy'])->name('parties.destroy');
Route::get('/pages/{page}', fn (string $page) => view('placeholder', ['page' => $page]))->where('page', '[a-z0-9-]+')->name('pages.show');
