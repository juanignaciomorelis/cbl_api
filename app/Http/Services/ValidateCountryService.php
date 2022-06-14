<?php

namespace App\Http\Services;

class ValidateCountryService
{

    public static function validate(string $country)
    {
    	$countries = config('app.countries');

    	if(in_array($country, $countries)) {
    		return true;
    	} else {
    		return false;
    	}
    }

}
