<?php

use App\Http\Controllers\QuoteController;
use App\Http\Controllers\QuoteDiscountController;
use App\Http\Controllers\QuoteItemController;
use Illuminate\Support\Facades\Route;

// Longer numbers do not fit a database key and would fail there.
Route::pattern('quote', '[0-9]{1,18}');
Route::pattern('item', '[0-9]{1,18}');

Route::redirect('/', '/quotes');

Route::resource('quotes', QuoteController::class)->except('destroy');
Route::put('quotes/{quote}/discount', QuoteDiscountController::class)->name('quotes.discount');
Route::resource('quotes.items', QuoteItemController::class)
    ->only(['store', 'edit', 'update', 'destroy'])
    ->scoped();
