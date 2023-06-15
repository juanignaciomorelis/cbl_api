<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Support\Facades\App;

class ContabiliumException extends Exception
{
    public function __construct(public $code_error, public $message = null, public $arrayError = []){
        parent::__construct();

        $isLocal = App::environment() === 'local';
        if(is_array($code_error)){
            foreach($code_error as $code){
                $this->message = $isLocal ? $this->message ?? config("exceptions.{$code}") : config("exceptions.{$code}");
                $this->arrayError = [...$this->arrayError, ["code" => $code, "message" => $message]];
            }
        }else{
            $this->message = $isLocal ? $this->message ?? config("exceptions.{$this->code_error}") : config("exceptions.{$this->code_error}");
        }
    }

    public function render($request)
    {       
        $message = App::environment() === 'local' ? (json_decode($this->message) ?? config("exceptions.{$this->code_error}")) : config("exceptions.{$this->code_error}");

        if($this->code_error === 'UNAUTHORIZED')
            return response()->json(["code" => $this->code_error, "message" => ''], 403);
        return response()->json(["code" => $this->code_error, "message" => $message], 400);  
    }
}
