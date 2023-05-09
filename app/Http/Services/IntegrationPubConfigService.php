<?php
namespace App\Http\Services;

use App\Repositories\Mssql\IntegrationPubConfigRepository;

class IntegrationPubConfigService extends Service{


    public function __construct(public IntegrationPubConfigRepository $repository){}

}