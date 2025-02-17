<?php

namespace App\Repositories\Mssql;

use App\Models\City;
use App\Models\Country;
use App\Models\Province;

class LocationRepository
{
    public function getCountries()
    {
        return Country::select('IDPais as id', 'Nombre as name')
            ->orderBy('Nombre')
            ->get()
            ->map(function ($country) {
                $country->id = (int) $country->id;
                return $country;
            });

    }

    public function getProvinces($countryId)
    {
        return Province::select('IDProvincia as id', 'Nombre as name', 'IDPais as countryId')
            ->where('IDPais', $countryId)->orderBy('Nombre')
            ->get()
            ->map(function ($province) {
                $province->id = (int) $province->id;
                $province->countryId = (int) $province->countryId;
                return $province;
            });
    }

    public function getCities($provinceId)
    {
        return City::select('IDCiudad as id', 'Nombre as name', 'IDProvincia as provinceId', 'CP as postalCode')
            ->where('IDProvincia', $provinceId)
            ->orderBy('Nombre')
            ->get()
            ->map(function ($city) {
                $city->id = (int) $city->id;
                $city->provinceId = (int) $city->provinceId;
                return $city;
            });
    }
}