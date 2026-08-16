<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'role' => $this->role->value,
            'business_name' => $this->business_name,
            'avatar_url' => $this->avatar_url,
            'email_verified' => (bool) $this->email_verified_at,
            'subscription' => [
                'required' => $this->isDesigner(),
                'has_access' => $this->hasDesignerAccess(),
                'on_trial' => $this->isDesigner() && $this->trial_ends_at?->isFuture() && ! $this->subscription?->ends_at?->isFuture(),
                'trial_ends_at' => $this->trial_ends_at,
                'plan' => $this->subscription?->plan,
                'status' => $this->subscription?->status,
                'ends_at' => $this->subscription?->ends_at,
            ],
            'created_at' => $this->created_at,
            'token_expires_at' => $request->user()?->currentAccessToken()?->expires_at,
        ];
    }
}
