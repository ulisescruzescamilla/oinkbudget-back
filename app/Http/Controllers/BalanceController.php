<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexBalanceRequest;
use App\Models\Balance;
use App\Repositories\BalanceRepository;
use Illuminate\Http\JsonResponse;

class BalanceController extends Controller
{
    public function __construct(private readonly BalanceRepository $balanceRepository) {}

    public function index(IndexBalanceRequest $request): JsonResponse
    {
        $periodId = $request->filled('period_id') ? $request->integer('period_id') : null;

        if ($request->input('group_by') === 'created_at') {
            return response()->json($this->balanceRepository->groupByDate($periodId));
        }

        $order = $request->input('order', 'desc');

        $response = $periodId
            ? $this->balanceRepository->filterByPeriod($periodId, $request->input('type'), $order)
            : $this->balanceRepository->filterByRangeAndType($request->input('range'), $request->input('type'), $order);

        return response()->json($response);
    }

    public function destroy(Balance $balance)
    {
        // delete balance and income/expense
        $this->balanceRepository->delete($balance);
    }
}
