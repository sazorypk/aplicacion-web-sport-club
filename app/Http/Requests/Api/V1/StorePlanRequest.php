<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Membership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('plans', 'name')],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'is_active' => ['sometimes', 'boolean'],
            'includes_all_disciplines' => ['sometimes', 'boolean'],
            'discipline_limit' => ['nullable', 'integer', 'min:1', 'max:'.count(Membership::DISCIPLINES)],
        ];
    }
}
