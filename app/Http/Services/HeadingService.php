<?php
namespace App\Http\Services;

use App\Http\Services\Service;
use App\Repositories\Mssql\HeadingRepository;
use App\Exceptions\ContabiliumException;

class HeadingService extends Service{

    public function __construct(
        public HeadingRepository $repository,
        ){}

    public function getHeadings($queryParams){
        $query = $this->repository->getHeadings($queryParams);

        if ($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($this->limit);

        return $query->limit($this->limit)->get();
    }


    public function getSubHeadings($queryParams,$id)
    {
        $query = $this->repository->getSubHeagins($queryParams,$id);
        $subHeadings = $query->get();

        return $subHeadings->count()>0 ? $subHeadings : []; 
    }
}