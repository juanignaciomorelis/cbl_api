<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Response;

class UnprocessableEntityException extends Exception
{
    public function __construct(string $message = 'Unprocessable Entity', array $errors = [])
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    /**
     * Render the exception as an HTTP response.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function render(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => $this->errors
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
