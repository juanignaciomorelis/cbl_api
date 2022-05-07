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
Route::controller(UserController::class)->prefix('profile')->group(function() {
        Route::post('/modify_email', 'modifyEmail');
});



/*
  Ejemplo rutas apuntando a un mismo controlador, agrupadas bajo un mismo prefijo, 
  a estas rutas se accederia de la siguiente manera: /api/login, /api/login/password_recovery
*/
Route::controller(LoginController::class)->prefix('login')->group(function() {
        Route::post('/', 'login');
        Route::post('/validate_code', 'validateCode');
        Route::post('/password_recovery', 'passwordRecovery');
});


/*
    Ruta de ejemplo para probar el funcionamiento del ORM (chequear metodo en el controlador).
*/

Route::get('/example', [LoginController::class, 'example'])->middleware(["auth"]);
Route::post('/logout', [LoginController::class, 'logout'])->middleware(["auth"]);


Route::post('/register', [RegisterController::class, 'register']);
Route::post('/change_password', [UserController::class, 'changePassword']);