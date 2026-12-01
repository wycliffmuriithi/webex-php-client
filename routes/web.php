<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('hello'));

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'laravel' => app()->version(),
    'php' => PHP_VERSION,
]));
