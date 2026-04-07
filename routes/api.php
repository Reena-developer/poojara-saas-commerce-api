<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Entry Point
|--------------------------------------------------------------------------
| Versioning lives here. All V1 routes are in routes/api_v1.php.
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(base_path('routes/api_v1.php'));