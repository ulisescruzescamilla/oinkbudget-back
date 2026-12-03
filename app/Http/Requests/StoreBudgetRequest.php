<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['user_id' => $this->user()?->id]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:255',
            'max_limit' => 'nullable|required_without:percentage_value|numeric|min:0',
            'percentage_value' => 'nullable|required_without:max_limit|integer|between:0,100',
            'expense_amount' => 'required|numeric|min:0',
            'category_id' => 'nullable|integer|exists:categories,id',
            'period_id' => 'nullable|integer|exists:periods,id',
            'user_id' => 'required|integer|exists:users,id',
        ];
    }
}
