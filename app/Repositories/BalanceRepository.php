<?php

namespace App\Repositories;

use App\DataTransferObjects\BalanceData;
use App\Models\Balance;
use App\Models\Period;
use Illuminate\Database\Eloquent\Collection;

class BalanceRepository
{
    public function filterByRangeAndType(?string $range, ?string $type, string $order = 'desc'): Collection
    {
        $query = Balance::query()->with('account');

        match ($range ?? 'today') {
            'today' => $query->whereDate('created_at', today()),
            'week' => $query->whereDate('created_at', '>=', today()->subDays(6)),
            'month' => $query->whereDate('created_at', '>=', today()->subDays(29)),
            default => null,
        };

        if ($type && $type !== 'all') {
            $query->where('type', $type);
        }

        return $query->orderBy('created_at', $order)->get();
    }

    /**
     * Groups balances by their UTC calendar day (Y-m-d substring of the UTC
     * `created_at`). The mobile client does not use this endpoint's
     * `group_by` grouping today — it fetches the flat, filtered list and
     * groups by calendar day itself, anchored to its own display timezone.
     * Do not reintroduce a hardcoded display-timezone conversion here.
     */
    public function groupByDate(?int $periodId = null): \Illuminate\Support\Collection
    {
        $period = $periodId ? Period::query()->findOrFail($periodId) : null;

        // today query by default
        $startDate = ($period?->start_date ?? now())->copy()->startOfDay();
        $endDate = ($period?->end_date ?? now())->copy()->endOfDay();

        $collection = Balance::query()
            ->with('account')
            ->whereBetween('created_at', [$startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')])
            ->orderBy('created_at', 'desc')
            ->get();

        return collect($collection)->groupBy(function ($balance) {
            return substr($balance['created_at'], 0, 10);
        });

    }

    /**
     * Balances created between the first and last day of the period, both included.
     */
    public function filterByPeriod(int $periodId, ?string $type, string $order = 'desc'): Collection
    {
        $period = Period::query()->findOrFail($periodId);

        $query = Balance::query()
            ->with('account')
            ->whereDate('created_at', '>=', $period->start_date->toDateString())
            ->whereDate('created_at', '<=', $period->end_date->toDateString());

        if ($type && $type !== 'all') {
            $query->where('type', $type);
        }

        return $query->orderBy('created_at', $order)->get();
    }

    public function lastMoves(int $userId, int $limit = 10): Collection
    {
        return Balance::query()
            ->with('account')
            ->where('account_id', '!=', null)
            ->whereHas('account', fn ($query) => $query->where('user_id', $userId))
            ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take($limit)
            ->get();
    }

    public function store(BalanceData $data): Balance
    {
        return Balance::query()->create($data->toArray());
    }

    public function update(Balance $balance, BalanceData $data): Balance
    {
        $balance->update($data->toArray());

        return $balance->fresh();
    }

    public function delete(Balance $balance): void
    {
        $balance->balanceable?->delete();
        $balance->delete();
    }
}
