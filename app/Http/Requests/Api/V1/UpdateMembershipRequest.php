<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Membership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMembershipRequest extends FormRequest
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
        /** @var Membership|null $membership */
        $membership = $this->route('membership');
        $membership?->loadMissing('plan');
        $limit = $membership?->plan?->discipline_limit ?? 1;

        return [
            'sede_id' => ['sometimes', 'integer', Rule::exists('sedes', 'id')->where('is_active', true)],
            'disciplines' => ['sometimes', 'array', 'size:'.$limit],
            'disciplines.*' => ['distinct', Rule::in(Membership::DISCIPLINES)],
            'status' => ['sometimes', 'string', Rule::in(['pending', 'active', 'cancelled'])],
        ];
    }
}
