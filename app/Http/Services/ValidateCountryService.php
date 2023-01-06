<?php

namespace App\Http\Services;

class ValidateCountryService
{

    public static function validate(string $country)
    {
    	$countries = config('app.countries');

    	return in_array($country, $countries);
    }

    public static function validateOnRegister(string $country)
    {
        $countries = config('app.countries_register');

    	return in_array($country, $countries);
    }

}
