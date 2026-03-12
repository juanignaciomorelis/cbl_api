<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Support\Facades\App;

class ContabiliumException extends Exception
{
    public function __construct(public $code_error, public $message = null, public $arrayError = [])
    {
        if(is_array($code_error)){
            foreach($code_error as $code){
                $this->message = config("exceptions.{$code}");
                $this->arrayError = [...$this->arrayError, ["code" => $code, "message" => $this->message]];       
            }
        }else{
            $this->message = config("exceptions.{$code_error}");
        }
    }

    public function render($request)
    {
        $error = count($this->arrayError) == 0 ? [["code" => $this->code_error, "message" => $this->message]] : $this->arrayError;
        
        if($this->code_error === 'UNAUTHORIZED' || 
           $this->code_error === 'USER_NOT_ALLOWED' || 
           $this->code_error === 'USER_PLAN_NOT_ALLOWED' ||
           $this->code_error === 'DASHBOARD_CONFIG_SAVE_NOT_ALLOWED' ||
           $this->code_error === 'DASHBOARD_WIDGET_NOT_ALLOWED' ||
           $this->code_error === 'ADDITIONAL_USER_NOT_BELONGS_TO_PARENT' ||
           $this->code_error === 'ADDITIONAL_USER_NOT_RELATED_TO_CHILD')
            return response()->json(["code" => $this->code_error, "message" => $this->message ?? ''], 403);
        return response()->json(["error" => $error], 400);       
    }
}