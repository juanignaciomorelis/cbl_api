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
use App\Providers\Addons\Facades\JWTAuth;

class BulkImportProcess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    
    //private $redis;

    public function __construct(private $token, private $country, private $userId)
    {
        //Guardado del token desatendido para el job
        Redis::connection($country)->hSet('header', 'token', json_encode([$token]));
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(BulkImportJobService $serviceImport)
    {
        $serviceImport->create($this->country, $this->userId, $this->token);
    }
}
