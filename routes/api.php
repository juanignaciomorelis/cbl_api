<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

/*
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
*/

Route::post('/register', [RegisterController::class, 'register']);


Route::controller(UserController::class)->prefix('profile')->group(function() {
        Route::post('/modify_email', 'modifyEmail');
        Route::post('/change_password', [UserController::class, 'changePassword']);

})->middleware(['auth']);


Route::controller(LoginController::class)->prefix('login')->group(function() {
        Route::post('/', 'login');
        Route::post('/validate_code', 'validateCode');
        Route::post('/password_recovery', 'passwordRecovery');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware(['auth']);


//ruta para hacer pruebas
Route::get('/example', [LoginController::class, 'example'])->middleware(['auth']);