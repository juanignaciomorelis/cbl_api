<?php

namespace App\Exceptions;

use App\Models\ErrorLog;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Throwable;

class Handler extends ExceptionHandler
{

    const HTTP_METHOD_NOT_ALLOWED = 405;

    const HTTP_BAD_REQUEST = 400;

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


    protected function context(): array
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
    public function register(): void
    {
        $classExceptions = [
            ContabiliumValidatorException::class,
            ValidationErrorProcessingException::class,
        ];

        $this->reportable(function (Throwable $e) use ($classExceptions) {
            if (!in_array(get_class($e), $classExceptions)) {
                dd($e);
                $this->createErrorLog($e);
            }
        });
    }

    public function render($request, Throwable $e)
    {
        Transactions::kill();
        $exceptionClassBaseName = class_basename($e);

        if ($e instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException) {
            return response(null, self::HTTP_METHOD_NOT_ALLOWED);
        }

        if (!$this->isDefinedException($exceptionClassBaseName)) {
            $message = App::environment() == "local" ? $e->getMessage() : null;
            return response([
                "code" => Str::upper(Str::of($exceptionClassBaseName)->snake()),
                "message" => $message
            ], self::HTTP_BAD_REQUEST);
        }

        return parent::render($request, $e);
    }

    private function createErrorLog(Throwable $e): void
    {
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
    }

    private function isDefinedException($exceptionBaseName): bool
    {
        return in_array($exceptionBaseName, [
            "ContabiliumException",
            "ContabiliumValidatorException",
            "ValidationErrorProcessingException"
        ]);
    }
}

