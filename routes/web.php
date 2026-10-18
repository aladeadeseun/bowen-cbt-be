<?php

use Illuminate\Support\Facades\Route;

// Route::get('*', function () {
//     return view('welcome');
// });

Route::get('/', function () {
    return response()->file(
        public_path('cbt/index.html')
    );
})->where(
    'path',
    '^(?!api(?:/|$)|sanctum(?:/|$)).*'
);
