
//ruta para hacer pruebas.
Route::get('/example', [LoginController::class, 'example'])->middleware(['auth']);

//Route::fallback(function(){ return response()->json(['message' => 'Page Not Found.'], 404);});