<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AvailableSlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {

        $maxPatients = $this->max_patients;
        $bookedCount = $this->booked_count;

        $isAvailable = $this->status === 'available' && $bookedCount < $maxPatients;

        return [
            'id' => $this->slot_id,
            'start_date' => $this->start_date->toISOString(),
            'end_date' => $this->end_date->toISOString(),
            'duration_minutes' => (int) $this->start_date->diffInMinutes($this->end_date),
            'is_available' => $isAvailable,
            'available_spots' => $isAvailable ? $maxPatients - $bookedCount : 0,
        ];
    }
}
