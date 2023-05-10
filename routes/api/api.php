
//ruta para hacer pruebas.
Route::get('/example', [LoginController::class, 'example'])->middleware(['auth']);


//Ruta para QA
Route::controller(QualityAssuranceController::class)->middleware(['auth','qa'])->prefix('qa')->group(function()
{
        Route::post('/delpopupkey','delShowPopupKey');
        Route::put('/updateplanexpiration', 'updatePlanExpiration');
});