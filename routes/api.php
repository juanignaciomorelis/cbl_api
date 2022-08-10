<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\FillableController;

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


Route::controller(RegisterController::class)->middleware(['xss'])->prefix('register')->group(function() {
        Route::post('/', 'register');
        Route::post('/private', 'registerPrivate');
        Route::post('/santander', 'registerSantander');
        Route::post('/discount', 'registerSantander');
        Route::post('/get_validation_code', 'getValidationCode');
        Route::post('/send_activation_code', 'sendActivationCode');
});


Route::controller(UserController::class)->middleware(['xss','auth'])->prefix('profile')->group(function() {
        Route::post('/modify_email', 'modifyEmail');
        Route::post('/change_password', 'changePassword');
        Route::post('/validate_jwt', 'validateJwt');
});

Route::controller(FillableController::class)->prefix('fillable')->group(function() {
        Route::get('/meet_us_by', 'getMeetUsByOptions');
});


Route::controller(LoginController::class)->prefix('login')->middleware(['xss'])->group(function() {
        Route::post('/', 'login');
        Route::get('/test','test');
        Route::post('/validate_jwt', 'validateJwt');
});

Route::controller(LoginController::class)->middleware(['xss','auth'])->prefix('login')->group(function() {
        Route::post('/validate_jwt', 'validateJwt');
        Route::post('/refresh_jwt', 'refreshJwt');
});

Route::post('/login/validate_code', [LoginController::class, 'validateCode'])->middleware(['xss','auth']);

Route::controller(PasswordController::class)->prefix('password')->middleware(['xss'])->group(function() {
        Route::post('/recovery', 'sendPasswordRecoveryEmail');
        Route::post('/recovery/change', 'setNewPassword');
        Route::post('/recovery/check_secret', 'checkSecret');
        Route::get('/recovery/secret', 'getSecret');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware(['xss','auth']);


//ruta para hacer pruebas
Route::get('/example', [LoginController::class, 'example'])->middleware(['xss','auth']);