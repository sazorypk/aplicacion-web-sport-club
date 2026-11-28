<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Membership;
use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMembershipRequest extends FormRequest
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
        $plan = Plan::whereKey($this->input('plan_id'))->where('is_active', true)->first();
        $excludeDisciplines = $plan?->includes_all_disciplines ?? false;
        $limit = $plan?->discipline_limit ?? 1;

        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'sede_id' => ['required', 'integer', Rule::exists('sedes', 'id')->where('is_active', true)],
            'disciplines' => [Rule::excludeIf($excludeDisciplines), 'required', 'array', 'size:'.$limit],
            'disciplines.*' => [Rule::excludeIf($excludeDisciplines), 'distinct', Rule::in(Membership::DISCIPLINES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'disciplines.required' => 'Selecciona las disciplinas que deseas practicar.',
            'disciplines.size' => 'Selecciona exactamente :size disciplina(s) para este plan.',
            'disciplines.*.distinct' => 'No puedes repetir una disciplina.',
            'disciplines.*.in' => 'Selecciona una disciplina válida.',
        ];
    }
}
