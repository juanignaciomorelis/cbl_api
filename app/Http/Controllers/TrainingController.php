<?php

namespace App\Http\Controllers;

use App\Http\Services\TrainingService;

class TrainingController extends Controller
{
    public function __construct(private TrainingService $service)
    {

    }

    public function index()
    {
        $trainings = $this->service->getTrainings();
    }

    public function next()
    {
        $training = $this->service->nextTraining();
    }
}
