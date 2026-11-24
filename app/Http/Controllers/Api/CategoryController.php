<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CategoryIndexRequest;
use App\Http\Resources\Product\CategoryResource;
use App\Models\Product\ProductCategory;
use App\Repositories\Product\CategoryRepositoryInterface;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories
    ) {
    }

    public function index(CategoryIndexRequest $request)
    {
        $categories = $this->categories->paginate(
            $request->validated(),
            $request->integer('per_page', 15)
        );

        return ApiResponse::success(CategoryResource::collection($categories));
    }

    public function show(ProductCategory $category)
    {
        return ApiResponse::success(new CategoryResource($category));
    }
}