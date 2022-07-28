<?php

namespace App\Http\Services;

class EmailService
{

    private string $email;

    public function __construct(string $email)
    {
        $this->email = $email;
    }


    public function isValid()
    {   
        $email_domain = strtolower(explode('@', $this->email)[1]);

        if(in_array($email_domain, config('register.fake_domains'))){
            return false;
        }

        return true;
    }



}
