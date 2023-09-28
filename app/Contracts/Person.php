<?php
namespace App\Contracts;

Interface Person{
    public function get($queryParams);
    public function show($id);
}