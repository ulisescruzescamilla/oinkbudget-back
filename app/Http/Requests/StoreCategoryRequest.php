<?php

namespace App\Http\Requests;

use App\Enums\BalanceTypeEnum;
use App\Models\Category;
use App\Rules\UniqueCaseInsensitive;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Trim the name before validating so the uniqueness check compares trimmed values.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }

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
            'name' => ['required', 'string', 'max:255', new UniqueCaseInsensitive(Category::class, 'name', 'Ya existe una categoría con ese nombre.', where: ['user_id' => $this->user()?->id])],
            'type' => ['required', 'string', Rule::enum(BalanceTypeEnum::class)],
            'color' => ['sometimes', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon_code' => 'sometimes|string|max:10',
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * Spanish messages for the name and type rules, shown by the app under their fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.string' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede tener más de :max caracteres.',
            'type.required' => 'El tipo es obligatorio.',
            'type.string' => 'El tipo debe ser ingreso o gasto.',
            'type.enum' => 'El tipo debe ser ingreso o gasto.',
        ];
    }
}
