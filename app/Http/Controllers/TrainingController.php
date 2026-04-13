<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\TrainingCollection;
use App\Http\Resources\TrainingResource;
use App\Http\Services\TrainingService;
use Illuminate\Http\Request;

class TrainingController extends Controller
{
    public function __construct(private TrainingService $service)
    {

    }

    public function index(Request $request)
    {
        $q = $request->query('search');

        $trainings = $this->service->getTrainings($q);

        return new TrainingCollection($trainings);
    }

    public function next()
    {
        $training = $this->service->nextTraining();

        return new TrainingResource($training);
    }
}
