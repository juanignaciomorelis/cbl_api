<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class ValidationErrorProcessingException extends Exception
{
    public function __construct(public object $validation, string $message = 'Unprocessable Entity')
    {
        parent::__construct($message);
    }

    /**
     * Render the exception as an HTTP response.
     *
     * @param $request
     * @return JsonResponse
     */
    public function render($request): \Illuminate\Http\JsonResponse
    {
        $this->map($request);
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => $this->errors
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    protected function map($request): void
    {
        $module = $this->module($request);
        $errors = (new ValidationException($this->validation))->errors();

        foreach ($this->validation->failed() as $field => $rule) {
            $listError = [];
            $errorsItems = [];
            $i = 0;
            foreach ($rule as $keyRule => $valueRule) {

                $errorsItems[] = array_merge($listError, [
                    "code" => $module . "_" . config("validation.{$keyRule}") ?? $keyRule,
                    "message" => $errors[$field][$i]]);
                ++$i;
            }
            $this->errors[$field] = $errorsItems;
        }
    }

    private function module($request): ?string
    {
        return match (true) {
            $request->is('api/receipt*') => 'RECEIPT',
            default => null,
        };
    }
}
