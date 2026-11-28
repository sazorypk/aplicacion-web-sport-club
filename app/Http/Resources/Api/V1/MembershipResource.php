<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipResource extends JsonResource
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
            'user_id' => $this->user_id,
            'status' => $this->status,
            'disciplines' => $this->disciplines ?? ($this->discipline ? [$this->discipline] : []),
            'price_at_signup' => (float) $this->price_at_signup,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'user' => UserResource::make($this->whenLoaded('user')),
            'plan' => PlanResource::make($this->whenLoaded('plan')),
            'sede' => SedeResource::make($this->whenLoaded('sede')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
