<?php

namespace App\Http\Requests;

use App\Models\AppointmentSlot;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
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
        $end_date = AppointmentSlot::find($this->slot_id)?->end_date; // if slot_id not exists the rule will stop the request 
        return [
            'patient_id' => 'required|integer|exists:patients,patient_id',
            'doctor_id' => 'required|integer|exists:doctors,doctor_id',
            'slot_id' => [
                'required',
                'integer',
                'exists:appointment_slots,slot_id',
                Rule::unique('appointments', 'slot_id')
                    ->where(function ($q) {
                        $q->where('patient_id', $this->patient_id)
                            ->where('status', '!=', 'cancelled');
                    }),
            ],
            'reason_for_visit' => 'required|string|max:1000|min:10',
            'appointment_date' => 'required|date|before_or_equal:'. $end_date .'|after_or_equal:today|date_format:Y-m-d', // we added to defin max patient by appointment date in max_patients_per_day in AppointmentSlot Model
        ];
    }
}
