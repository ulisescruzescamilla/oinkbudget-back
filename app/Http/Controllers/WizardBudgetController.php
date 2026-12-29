<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWizardBudgetRequest;
use App\Services\BudgetWizard;
use Illuminate\Http\JsonResponse;

class WizardBudgetController extends Controller
{
    public function __construct(private readonly BudgetWizard $budgetWizard) {}

    public function store(StoreWizardBudgetRequest $request): JsonResponse
    {
        $result = $this->budgetWizard->store($request->validated(), $request->user()->id);

        return response()->json($result, 201);
    }
}
