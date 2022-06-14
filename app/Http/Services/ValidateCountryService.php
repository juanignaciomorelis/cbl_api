<?php

namespace App\Http\Services;

class ValidateCountryService
{

	const COUNTRY_CODE = [
        'ar' => 'Argentina',
        'uy' => 'Uruguay',
        'cl' => 'Chile'
    ];


    public static function validate(string $country)
    {
    	if(isset($_ENV['COUNTRIES']) && !is_null($_ENV['COUNTRIES']))
    	{
    		$countries = explode(',', $_ENV['COUNTRIES']);
    		if(in_array($country, $countries)) {
    			return true;
    		} else {
    			return false;
    		}
    	} else {
    		return false;
    	}
    }

}
