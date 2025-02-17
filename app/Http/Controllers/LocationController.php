<?php

namespace App\Http\Controllers;

use App\Http\Services\LocationService;

class LocationController extends Controller
{

    public function __construct(private readonly LocationService $locationRepository)
    {
    }

    public function getCountries()
    {
        return $this->locationRepository->getCountries();
    }

    public function getProvinces(int $countryId)
    {
        return $this->locationRepository->getProvinces($countryId);
    }

    public function getCities(int $provinceId)
    {
        return $this->locationRepository->getCities($provinceId);
    }
}