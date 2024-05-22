<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\BulkImportMongoRepository;
use App\Repositories\Mssql\BulkImportRepository;
use App\Repositories\Redis\BulkImportRedis;
use Illuminate\Database\Eloquent\Collection;

class BulkImportService extends Service
{
    public function __construct(public BulkImportRepository $repository){       
    }


    public function store($payload){
        $start = microtime(true);
        if($this->running()) throw new ContabiliumException('BULK_IMPORT_RUNNING');
        unset($payload['file']);
        var_dump('Store check running '.(microtime(true) - $start));

        $start = microtime(true);
        $this->repository->dropTable();
        var_dump('Drop table : '.(microtime(true) - $start));

        $start = microtime(true);
        $this->repository->createTable();
        var_dump('Create table '.(microtime(true) - $start));

        $start = microtime(true);
        $this->repository->insertTable(array_values($payload));
        var_dump('Insert datos '.(microtime(true) - $start));

        return response()->json($payload, 200);
    }


    public function running() : bool {
        $redis = new BulkImportRedis;
        return $redis->BulkImportRunning();
    }


    public function index(){
        $mongo = new BulkImportMongoRepository;
        $query = $mongo->getHistory();

        if($this->running() && (request()->input('page', 1) || request()->input('page', null))){
           if ($first = $query->first()) $first['running'] = 'inProgress';
        }

        return $query->paginate(config('bulkimport.limit'));
    }

}