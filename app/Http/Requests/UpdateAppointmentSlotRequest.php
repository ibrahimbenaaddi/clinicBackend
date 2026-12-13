<?php

namespace App\Http\Requests;

use App\Models\AppointmentSlot;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentSlotRequest extends FormRequest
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
        $slot = AppointmentSlot::find($this->route('slotId'));
        $doctorId = ! $this->doctor_id ? $slot->doctor_id : $this->doctor_id;

        $lastSlotDate = AppointmentSlot::where('doctor_id', $doctorId)->whereNot('slot_id', $slot->slot_id)->latest('end_date')->first()?->end_date ?? today();

        return [
            'doctor_id' => 'sometimes|integer|exists:doctors,doctor_id',
            'start_date' => [
                'sometimes',
                'date',
                'after_or_equal:' . $lastSlotDate,
                'date_format:Y-m-d',
            ],
            'end_date' => 'sometimes|date|after_or_equal:start_date|date_format:Y-m-d',
            'status' => 'sometimes|string|in:available,blocked,full,cancelled',
        ];
    }
}
