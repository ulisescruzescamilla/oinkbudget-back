<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            // Balances are filtered by date only through `period_id`.
            'start_date' => 'prohibited',
            'end_date' => 'prohibited',
            'order' => 'nullable|in:asc,desc',
            'group_by' => 'nullable|string|in:created_at,account_id',
            'range' => 'nullable|string|in:today,week,month,all',
            'type' => 'nullable|string|in:income,expense,all',
            'period_id' => 'nullable|integer|exists:periods,id',
        ];
    }
}
