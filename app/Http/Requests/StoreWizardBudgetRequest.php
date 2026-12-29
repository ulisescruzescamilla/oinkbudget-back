<?php

namespace App\Http\Requests;

use App\Rules\Iso8601Offset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWizardBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'income' => ['required', 'array'],
            'income.amount' => ['required', 'numeric', 'min:0'],
            'income.description' => ['required', 'string'],
            'income.account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)->withoutTrashed()],
            'income.category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $userId)->where('type', 'income')->withoutTrashed()],
            'income.created_at' => ['sometimes', 'nullable', 'date', new Iso8601Offset],
            'budgets' => ['required', 'array', 'min:1'],
            'budgets.*.recurrent_budget_id' => ['required', 'integer', 'distinct', Rule::exists('recurrent_budgets', 'id')->withoutTrashed()],
            'budgets.*.max_limit' => ['required', 'numeric', 'min:0'],
        ];
    }
}
