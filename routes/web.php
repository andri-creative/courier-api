<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Courier API',
    'version' => '1.0.0',
    'endpoint' => '/api/couriers',
]));
