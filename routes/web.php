<?php

use Illuminate\Support\Facades\Route;

// Route::get('*', function () {
//     return view('welcome');
// });

// Serve the React app for every non-API path so deep links (e.g. /staff/settings/courses) survive a refresh
Route::get('/{path?}', function () {
    return response()->file(
        public_path('cbt/index.html')
    );
})->where(
    'path',
    '^(?!api(?:/|$)).*'
);
