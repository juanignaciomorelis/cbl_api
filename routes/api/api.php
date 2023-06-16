<?php

use App\Http\Controllers\CompanyController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\FillableController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\QualityAssuranceController;
use App\Http\Middleware\QualityAssurance;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Controllers\TreasuryController;
use App\Http\Controllers\QualityAssuranceController;
use App\Http\Middleware\QualityAssurance;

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
        Route::post('/private', 'registerPrivate');
        Route::post('/santander', 'registerSantander');
        Route::post('/discount', 'registerSantander');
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
        Route::get('/test','test');
        Route::post('/validate_jwt', 'validateJwt');
});

Route::controller(LoginController::class)->middleware(['auth'])->prefix('login')->group(function() {
        Route::post('/validate_jwt', 'validateJwt');
        Route::post('/refresh_jwt', 'refreshJwt');
});

Route::post('/login/validate_code', [LoginController::class, 'validateCode'])->middleware(['auth']);

Route::controller(PasswordController::class)->prefix('password')->group(function() {
        Route::post('/recovery', 'sendPasswordRecoveryEmail');
        Route::post('/recovery/change', 'setNewPassword');
        Route::post('/recovery/check_secret', 'checkSecret');
        Route::get('/recovery/secret', 'getSecret');
});

Route::controller(UserController::class)->middleware(['auth'])->group(function() {
        Route::get('/permissions', 'getPermissions');
});

Route::controller(DashboardController::class)->middleware(['auth'])->prefix('dashboard')->group(function() {
        Route::get('/get_pending_bills', 'getPendingBills');
        Route::get('/get_pending_payment', 'getPendingPayment');
        Route::get('/get_saving_banks', 'getSavingBanks');
        Route::get('/get_change_type', 'getChangeType');
        Route::put('/changeType', 'updateChangeType');
        Route::get('/get_notifications', 'getNotifications');
        Route::post('/readnotification', 'readNotification');
        Route::get('/comparativesales', 'ComparativeSales');
        Route::get('/annualsales', 'AnnualSales');
        Route::get('/salesvsbuys', 'salesVsBuys');
        Route::get('/expiredplannotifications', 'expiredPlanNotifications');
        Route::post('/closedpopup', 'closedPopUp');
});

Route::controller(CompanyController::class)->middleware(['auth'])->prefix('company')->group(function()
{
        Route::get('/list','CompaniesList');
        Route::post('/changecompany', 'changeCompany');
});

/* Route::controller(TreasuryController::class)->middleware(['auth'])->prefix('treasury')->group(function()
{
        Route::post('/financialinstitutions','financialInstitutions');
        Route::get('/financialinstitutions/{http_code?}','showFinancialInstitutions');
        Route::put('/financialinstitutions/{http_code?}','updateFinancialInstitutions');
        Route::delete('/financialinstitutions/{http_code?}','destroyFinancialInstitutions');
        Route::get('/currencies/{http_code?}','currencies');
        Route::get('/banks/{http_code?}','banks');
        Route::get('/accountsplan/{http_code?}','accountsPlan');
}); */

Route::controller(MessageController::class)->middleware(['auth'])->prefix('message')->group(function()
{
        Route::get('/banner','bannerMessage');
});


Route::post('/logout', [LoginController::class, 'logout'])->middleware(['auth']);

//ruta para hacer pruebas.
Route::get('/example', [LoginController::class, 'example'])->middleware(['auth']);

//Route::fallback(function(){ return response()->json(['message' => 'Page Not Found.'], 404);});

Route::controller(QualityAssuranceController::class)->middleware(['auth','qa'])->prefix('qa')->group(function()
{
        Route::post('/delpopupkey', 'delShowPopupKey');
        Route::put('/updateplanexpiration', 'updatePlanExpiration');

});