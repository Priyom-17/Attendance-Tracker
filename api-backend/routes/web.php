<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'Attendance Tracker API',
    ]);
});

require __DIR__.'/auth.php';
