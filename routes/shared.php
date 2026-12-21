<?php

use App\Http\Controllers\SharedQuoteController;
use Illuminate\Support\Facades\Route;

// Pages for clients. They run without the session, so they set no cookies.
Route::pattern('token', '[A-Za-z0-9]{40}');

Route::get('q/{token}', [SharedQuoteController::class, 'show'])->name('shared.show');
Route::get('q/{token}/pdf', [SharedQuoteController::class, 'pdf'])->name('shared.pdf');
