<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentSlotResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->slot_id,
            'doctor' => new DoctorResource($this->whenLoaded('doctor')),
            'start_date' => $this->start_date->format('Y-m-d'),
            'end_date' => $this->end_date->format('Y-m-d'),
            'status' => $this->status ?? 'available',
            'max_patients' => $this->max_patients,
            'booked_count' => $this->booked_count ?? 0,
        ];
    }
}
