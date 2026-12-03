<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\CategoryData;
use App\DataTransferObjects\CategoryUpdateData;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Repositories\CategoryRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryRepository $categoryRepository) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->categoryRepository->get($request->user()->id));
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryRepository->store(CategoryData::fromValidated($request->validated()));

        return response()->json($category, 201);
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        Gate::authorize('update', $category);

        $category = $this->categoryRepository->update($category, CategoryUpdateData::fromValidated($request->validated()));

        return response()->json($category);
    }

    public function destroy(Category $category): Response
    {
        Gate::authorize('delete', $category);

        $this->categoryRepository->delete($category);

        return response()->noContent();
    }
}
