<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\CategoryCollection;
use App\Http\Services\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * @throws \Throwable
     */
    public function __construct(
        private CategoryService $categoryService
    )
    {
    }

    /**
     * @throws \Throwable
     */
    public function index(Request $request)
    {
        $catetgories = $this->categoryService->getCategories($request->query());
        return new CategoryCollection($catetgories);
    }

}
