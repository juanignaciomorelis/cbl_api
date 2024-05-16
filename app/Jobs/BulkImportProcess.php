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
    public function __construct(private $request)
    {
        $redis = Redis::connection(JWTAuth::country());
        $redis->hSet('header', 'token', json_encode([$this->request])); //Guardado del token desatendido para el job
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(BulkImportJobService $serviceImport)
    {
        $serviceImport->create($this->request['authorization'][0], JWTAuth::country(), JWTAuth::id());
    }
}
