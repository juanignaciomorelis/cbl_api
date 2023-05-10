<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Support\Facades\App;

class ContabiliumException extends Exception
{
    public function __construct(public $code_error, public $message = null){
        parent::__construct();
        $this->message = json_encode($this->message);
    }

    public function render($request)
    {       
        $message = App::environment() === 'local' 
        ? (json_decode($this->message) ?? config("excpetions.{$this->code_error}"))
        : (config("excpetions.{$this->code_error}") ?? json_decode($this->message));

        if($this->code_error === 'UNAUTHORIZED')
            return response()->json(["code" => $this->code_error, "message" => ''], 403);
        return response()->json(["code" => $this->code_error, "message" => $message], 400);       
    }
}
