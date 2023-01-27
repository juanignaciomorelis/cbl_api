<?php
namespace App\Http\Helper;

class PhoneHelper
{
    public function phoneParsed(mixed $phone) : int
    {
        $phone = (int)preg_replace('(\D)', '', $phone);

        return $phone;
    }
}
