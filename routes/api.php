<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\RequestAdminController;
use App\Http\Controllers\FillableController;
use App\Http\Controllers\DashboardController;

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


Route::controller(RegisterController::class)->prefix('register')->group(function() {
        Route::post('/', 'register');
        Route::post('/get_validation_code', 'getValidationCode');
        Route::post('/send_activation_code', 'sendActivationCode');
});


Route::controller(UserController::class)->middleware(['auth'])->prefix('profile')->group(function() {
        Route::post('/modify_email', 'modifyEmail');
        Route::post('/change_password', 'changePassword');
        Route::post('/validate_jwt', 'validateJwt');
});

Route::controller(FillableController::class)->prefix('fillable')->group(function() {
        Route::get('/meet_us_by', 'getMeetUsByOptions');
});


Route::controller(LoginController::class)->prefix('login')->group(function() {
        Route::post('/', 'login');
        Route::post('/validate_code', 'validateCode');
        Route::post('/validate_jwt', 'validateJwt');
});

Route::controller(PasswordController::class)->prefix('password')->group(function() {
        Route::post('/recovery', 'sendPasswordRecoveryEmail');
        Route::post('/recovery/change', 'setNewPassword');
        Route::post('/recovery/check_secret', 'checkSecret');
        Route::get('/recovery/secret', 'getSecret');
});

// Dashboard
Route::controller(DashboardController::class)->middleware(['auth'])->prefix('dashboard')->group(function() {
        Route::get('/get_pending_bills', 'getPendingBills');
});

Route::controller(DashboardController::class)->middleware(['auth'])->prefix('dashboard')->group(function() {
        Route::get('/get_pending_payment', 'getPendingPayment');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware(['auth']);


//ruta para hacer pruebas
Route::get('/example', [LoginController::class, 'example'])->middleware(['auth']);