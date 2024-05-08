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
use App\Models\JobUserLog;

class BulkImportProcess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    private $redis;
    
    public function __construct(private $country, private $header, private $userId)
    {
        $this->redis = Redis::connection($this->country);
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(BulkImportJobService $serviceImport)
    {
        $this->redis->hSet('header', 'token', json_encode([$this->header]));
        $mongoLog = $serviceImport->create($this->country, $this->userId);

        if(!empty($mongoLog[0])) {
            JobUserLog::create([
                'user' => $this->userId,
                'country' => $this->country,
                'header' => $this->header,
                'log' => $mongoLog
            ]);
        }
        //$this->redis->del('header');
    }
}
