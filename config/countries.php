<?php

use Illuminate\Support\Str;

return [

	'name' => [
            'ar' => 'Argentina',
            'uy' => 'Uruguay',
            'cl' => 'Chile',
            'py' => 'Paraguay'
	],
    
        'name_reverse' => [
            'Argentina' => 'ar',
            'Uruguay' 	=> 'uy',
            'Chile' 	=> 'cl',
            'Paraguay'  => 'py'
	],

	'phone_regex' => [
            'ar' => '/^\+54 ((\(?\d{3}\)? \d{4})|(\(?\d{4}\)? \d{3})|(\(?\d{5}\)? \d{2}))-\d{4}$/',
            'cl' => '/^\+56 ((\(?\d{3}\)? \d{4})|(\(?\d{4}\)? \d{3})|(\(?\d{5}\)? \d{2}))-\d{4}$/',
            'uy' => '/^\+598 ((\(?\d{3}\)? \d{4})|(\(?\d{4}\)? \d{3})|(\(?\d{5}\)? \d{2}))-\d{4}$/',
            'py' => '/^\+598 ((\(?\d{3}\)? \d{4})|(\(?\d{4}\)? \d{3})|(\(?\d{5}\)? \d{2}))-\d{4}$/'	
	],

	'currency' => [
            'ar' => '$',
            'cl' => 'CLP',
            'uy' => 'UYU',
            'py' => 'Gs'
	],
    
        'url' => [
            'ar' => '.com',
            'cl' => '.cl',
            'uy' => '.com.uy',
            'py' => '.com.py'
        ]

];