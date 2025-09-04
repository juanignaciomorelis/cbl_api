<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Response;

class ValidationErrorProcessingException extends Exception
{
    private array $errors = [];

    public function __construct(public Validator $validation, string $message = 'Unprocessable Entity')
    {
        parent::__construct($message);
    }

    public function render($request): \Illuminate\Http\JsonResponse
    {
        $this->mapErrorsFromValidation($request);
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => $this->errors
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    protected function mapErrorsFromValidation($request): void
    {
        $module = $this->getModuleFromRequestPath($request);
        $errors = $this->validation->errors()->toArray();
        foreach ($this->validation->failed() as $field => $rule) {
            $this->processErrors($rule, $module, $errors, $field);
        }
    }

    private function processErrors($rule, $module, $errors, $field): void
    {
        $errorItemsForField = [];
        $errorIndex = 0;
        foreach ($rule as $errorType => $errorRules) {
            $ruleType = $errorType !== null
                ? ($this->isCustomRuleClass($errorType) ? class_basename($errorType) : (string)$errorType)
                : 'unknown';

            $errorCode = $module . "_" . config("validation.{$ruleType}", strtoupper($ruleType));

            // Verificar que el error existe para ese índice
            $errorMessage = $errors[$field][$errorIndex] ?? 'Error desconocido';

            $errorItemsForField[] = ["code" => $errorCode, "message" => $errorMessage];
            ++$errorIndex;

        }
        $this->errors[$field] = $errorItemsForField;
    }

    private function getModuleFromRequestPath($request): ?string
    {
        return match (true) {
            $request->is('api/receipt*') => 'RECEIPT',
            default => null,
        };
    }

    private function isCustomRuleClass($rule): bool
    {
        if (class_exists($rule)) {
            $reflection = new \ReflectionClass($rule);
            return $reflection->implementsInterface(Rule::class);
        }

        return false;
    }
}
