<?php
namespace App\Http\Helper;

class PhoneHelper
{
    public function phoneParsed(mixed $phone) : string
    {
        $phone = preg_replace('(\D)', '', $phone);

        return $phone;
    }
}
