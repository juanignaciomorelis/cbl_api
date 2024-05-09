<?php

namespace App\Repositories\Mongo;

use App\Models\JobUserLog;
use App\Providers\Addons\Facades\JWTAuth;

class BulkImportMongoRepository
{
    public function getHistory(){
        $query = JobUserLog::query();
        $query->where(['user', JWTAuth::id()],['country', JWTAuth::country()]);
        
        return $query->orderBy('created_at', 'DESC');    
    }


}