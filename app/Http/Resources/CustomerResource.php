<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'notes' => $this->notes,
            'birthday' => $this->birthday?->toDateString(),
            'loyalty_points' => $this->loyalty_points,
            'measurement_consent' => $this->measurement_consent,
            'measurement_consent_at' => $this->measurement_consent_at,
            'photograph_consent' => $this->photograph_consent,
            'photograph_consent_at' => $this->photograph_consent_at,
            'has_account' => (bool) $this->customer_user_id,
            'invitation' => $this->whenLoaded('latestInvitation', fn () => $this->latestInvitation ? [
                'status' => $this->latestInvitation->accepted_at ? 'accepted' : ($this->latestInvitation->revoked_at ? 'revoked' : ($this->latestInvitation->expires_at->isPast() ? 'expired' : 'pending')),
                'expires_at' => $this->latestInvitation->expires_at,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
