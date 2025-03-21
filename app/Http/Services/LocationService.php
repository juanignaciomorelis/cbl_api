<?php

namespace App\Http\Services;

use App\Repositories\Mssql\LocationRepository;

class LocationService extends Service
{
    public function __construct(private readonly LocationRepository $locationRepository)
    {
        parent::__construct();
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