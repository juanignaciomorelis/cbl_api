<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

use App\Http\Services\BulkImportJobService;
use Illuminate\Support\Facades\Redis;
use App\Models\JobUserLog;

class BulkImportProcess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    
    //private $redis;

    public function __construct(private $token, private $userId, private $country, private $userMail)
    {
        //Guardado del token desatendido para el job
        //REDIS global para los job sin importar el pais del usuario
        Redis::connection(config('queue.connections.redis.connection'))->rpush('cbl_bulkimport_queue', json_encode(['userid' => $userId, 'country' => $country, 'token' => $token]));
        
        //Inicio de la bandera en redis [country][userId][status]
        $redis = Redis::connection($country);
        
        $redis->hSet('job_notify_' . $country . '_' . $userId, 'startDate', now()->format('d-m-Y H:i:s'));
        
        $redis->expire('job_notify_' . $country . '_' . $userId, config('bulkimport.ttl')); // TTL en segundos
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(BulkImportJobService $serviceImport)
    {
        $serviceImport->create($this->userId, $this->country, $this->userMail);
    }
    
    /*
     * Metodo que toma los errores al procesar el job
     */
    public function failed(?Throwable $exception): void
    {
        //Se guarda el error en mongo
        $log = [['code' => "INTERNAL_JOB_ERROR", 'message' => 'Please contact your administrator',
            'error' => [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'message' => $exception->getMessage()
                ]
        ]];
        JobUserLog::create(['user' => $this->userId, 'country' => $this->country, 'log' => $log]);
        //Se elimina la bandera de redis
        Redis::connection($this->country)->del('job_notify_' . $this->country . '_' . $this->userId);
    }
}
