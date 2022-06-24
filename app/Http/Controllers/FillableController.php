<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FillableController extends Controller
{

    public function getMeetUsByOptions()
    {
        return config('fillable.meet_us_by');
    }
}
