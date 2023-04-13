<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Support\Facades\App;

class ContabiliumException extends Exception
{
    public function __construct(public $code, public $message = null){
        parent::__construct();
    }

    public function render($request)
    {       

        $message = App::environment() === 'local' ? $this->message : config("excpetions.{$this->code}");

        if($this->code === 'UNAUTHORIZED')
            return response()->json(["code" => $this->code, "message" => ''], 403);
        return response()->json(["code" => $this->code, "message" => $message], 400);       
    }
}
