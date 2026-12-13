<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $appointmentId = $this->route('appointmentId');
        $appointment = Appointment::find($appointmentId);
        $slotId = ! $this->slot_id ? $appointment->appointmentSlot->slot_id : $this->slot_id;
        $patientId = ! $this->patient_id ? $appointment->patient_id : $this->patient_id;
        $end_date = AppointmentSlot::find($slotId)->end_date;

        return [
            'patient_id' => 'sometimes|integer|exists:patients,patient_id',
            'doctor_id' => 'sometimes|integer|exists:doctors,doctor_id',
            'slot_id' => [
                'sometimes',
                'integer',
                'exists:appointment_slots,slot_id',
                Rule::unique('appointments', 'slot_id')
                    ->where(function ($q) use ($patientId) {
                        $q->where('patient_id', $patientId)
                            ->where('status', '!=', 'cancelled');
                    }),
            ],
            'status' => 'sometimes|string|in:pending,confirmed,completed,cancelled,no_show',
            'reason_for_visit' => 'sometimes|string|max:1000|min:10',
            'appointment_date' => 'sometimes|date|before_or_equal:' . $end_date . 'after_or_equal:today|date_format:Y-m-d',
        ];
    }
}
