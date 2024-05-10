<?php

namespace App\Repositories\Mongo;

use App\Models\JobUserLog;
use App\Providers\Addons\Facades\JWTAuth;

class BulkImportMongoRepository
{
    public function getHistory(){
        return JobUserLog::where([['user', JWTAuth::id()],['country', JWTAuth::country()]])
            ->orderBy('created_at', 'DESC')
            ->get();
    }


}