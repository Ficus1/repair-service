<?php

use Illuminate\Support\Facades\Route;

// Все запросы кроме API отдаём Vue Router
// Это нужно чтобы при обновлении страницы на /dispatcher не получить 404
Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');
