<?php

use Illuminate\Support\Facades\Route;

// Web routes — left as default (no SPA catch-all needed; frontend is isolated)
Route::get('/', function () {
    return response()->json(['message' => 'InventoryOps API is running.']);
});
