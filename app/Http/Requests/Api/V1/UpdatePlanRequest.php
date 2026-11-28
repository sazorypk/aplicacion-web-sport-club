<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Membership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('plan')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $planId = $this->route('plan')?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('plans', 'name')->ignore($planId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'is_active' => ['sometimes', 'boolean'],
            'includes_all_disciplines' => ['sometimes', 'boolean'],
            'discipline_limit' => ['nullable', 'integer', 'min:1', 'max:'.count(Membership::DISCIPLINES)],
        ];
    }
}
