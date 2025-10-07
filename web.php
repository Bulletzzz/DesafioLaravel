<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/payments/process', [PaymentController::class, 'process']);
Route::post('/payment/process', 'PaymentController@process');
