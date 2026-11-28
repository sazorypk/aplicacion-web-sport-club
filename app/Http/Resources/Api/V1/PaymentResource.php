<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'membership_id' => $this->membership_id,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'method' => $this->method,
            'reference' => $this->reference,
            'paid_at' => $this->paid_at?->toISOString(),
            'membership' => MembershipResource::make($this->whenLoaded('membership')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
