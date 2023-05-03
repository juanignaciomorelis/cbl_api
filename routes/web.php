<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RequestAdminController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/*Route::controller(RequestAdminController::class)->prefix('requestctl')->group(function() {
        Route::get('/', 'dashboard');
});*/
Route::fallback(function(){return response()->json(['message' => 'Page Not Found.'], 404);});