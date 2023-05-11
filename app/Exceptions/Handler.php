<?php

namespace App\Exceptions;

use Throwable;
use App\Models\ErrorLog;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\App;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];


    protected function context()
{
    return array_merge(parent::context(), [
        'user_id' => JWTAuth::check() ? JWTAuth::id() : null,
    ]);

}

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            if((class_basename($e) !== "ContabiliumValidatorException"))
                ErrorLog::create([
                    "type" => class_basename($e),
                    "message" => $e->getMessage(),
                    "uri" => request()->route()?->uri,
                    "method" => request()->route()?->method,
                    "code_error" => $e->code_error ?? $e->getCode(), 
                    "line" => $e->getLine(),
                    "file" => $e->getFile(),
                    "context" => $this->context(),
                ]);
        });
    
    }


    public function render($request, Throwable $e)
    {
        if(App::environment() === 'local' && class_basename($e) !== "ContabiliumException"){
            return response()->json($e->getMessage());       
        }

        if ($e instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException)
            return response(null, 405);
            
        if((class_basename($e) !== "ContabiliumException") && (class_basename($e) !== "ContabiliumValidatorException")) 
            return response(["code" => Str::upper( Str::of(class_basename($e))->snake()),"message" => App::environment() == "local" ? $e->getMessage() : null], 400);
        
       return parent::render($request, $e);
    }
}

