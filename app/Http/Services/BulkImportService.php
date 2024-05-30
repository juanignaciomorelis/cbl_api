<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\BulkImportMongoRepository;
use App\Repositories\Mssql\BulkImportRepository;
use App\Repositories\Redis\BulkImportRedis;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class BulkImportService extends Service
{
    public function __construct(public BulkImportRepository $repository){       
    }


    public function store($payload){
        if($this->running()) throw new ContabiliumException('BULK_IMPORT_RUNNING');
        unset($payload['file']);

        $this->repository->dropTable();
        $this->repository->createTable();

        $this->repository->insertTable(array_values($payload));

        return response()->json($payload, 200);
    }


    public function running() : bool {
        $redis = new BulkImportRedis;
        return $redis->BulkImportRunning();
    }

    /**
     * Get history from mongo
     *
     * @return LengthAwarePaginator
     */
    public function index(): LengthAwarePaginator
    {
        $query = $this->getHistory();

        if($this->isRunningAndPageOne()) {
            $this->updateFirstRecord($query);
        }
        return $query->paginate(config('bulkimport.limit'));
    }


    /**
     * Get history from mongo
     *
     * @return Collection
     */
    private function getHistory(): Collection
    {
        $mongo = new BulkImportMongoRepository;
        return $mongo->getHistory();
    }

    /**
     * Update the first record in the collection
     *
     * @param Collection $query
     * @return void
     */
    private function updateFirstRecord(Collection $query): void
    {
        if ($query->isNotEmpty()) {
            $query->transform(function ($item, $key) {
                if ($key === 0) {
                    $item['running'] = 'inProgress';
                    $item['date'] = now();
                    $item['log'] = [];
                }
                return $item;
            });
        }
    }

    /**
     * Check if the application is running and page number is one.
     *
     * @return bool
     */
    private function isRunningAndPageOne(): bool
    {
        return $this->running() && (! request()->has('page') || request()->input('page') == 1);
    }
}