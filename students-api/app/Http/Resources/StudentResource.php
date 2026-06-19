<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * Shape matches the frontend `Student` type.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_number' => $this->student_number,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'gender' => $this->gender?->value,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'nationality_id' => $this->nationality_id,
            'supervisor_id' => $this->supervisor_id,
            'supervisor' => $this->whenLoaded('supervisor', fn () => $this->supervisor?->name),
            'email' => $this->email,
            'phone' => $this->phone,
            'photo_url' => $this->photo_url,
            'status' => $this->status?->value,
            'department' => $this->department?->value,
            // Safe boolean flag (no secrets) so the admin UI knows whether
            // generating will RESET an existing password.
            'has_credentials' => $this->credentials_generated_at !== null,
            'username' => $this->username,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            // Included only when the relation is eager-loaded (avoids N+1).
            'nationality' => new NationalityResource($this->whenLoaded('nationality')),
        ];
    }
}
