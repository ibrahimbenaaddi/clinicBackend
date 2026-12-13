<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->appointment_id,
            'patient' => new PatientResource($this->whenLoaded('patient')),
            'doctor' => new DoctorResource($this->whenLoaded('doctor')),
            'record' => new MedicalRecordResource($this->whenLoaded('record')),
            'invoices' => InvoiceResource::collection($this->whenLoaded('invoices')) ,
            'start_time' => $this->start_time->format('H:i:s'),
            'end_time' => $this->end_time->format('H:i:s'),
            'appointment_date' => $this->appointment_date->format('Y-m-d'),
            'status' => $this->status ?? 'pending',
            'reason_for_visit' => $this->reason_for_visit,
        ];
    }
}