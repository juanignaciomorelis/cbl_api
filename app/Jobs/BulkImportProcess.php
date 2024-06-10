<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

use App\Http\Services\BulkImportJobService;
use Illuminate\Support\Facades\Redis;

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
        //Recordar setear un REDIS global para los job sin importar el pais del usuario
        Redis::connection(config('queue.connections.redis.connection'))->rpush('cbl_bulkimport_queue', json_encode(['userid' => $userId, 'country' => $country, 'token' => $token]));
        
        //Inicio de la bandera en redis [country][userId][status]
        Redis::connection($country)->hSet('job_notify_' . $country . '_' . $userId, 'status', 1);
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
}
