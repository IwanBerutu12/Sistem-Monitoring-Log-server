<?php

use App\Http\Controllers\Api\LogReceiverController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/log/receive', [LogReceiverController::class, 'store']);
