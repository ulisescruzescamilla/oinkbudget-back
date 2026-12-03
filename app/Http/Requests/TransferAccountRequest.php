<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ownedAccount = Rule::exists('accounts', 'id')->where('user_id', $this->user()?->id);

        return [
            'account_from' => ['required', 'numeric', $ownedAccount],
            'account_to' => ['required', 'numeric', 'different:account_from', $ownedAccount],
            'amount' => 'required|numeric|min:1',
        ];
    }
}
