<?php

namespace App\Http\Requests;

use App\Models\AppointmentSlot;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentSlotRequest extends FormRequest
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
        $lastSlotDate = AppointmentSlot::where('doctor_id', $this->doctor_id)->latest('end_date')->first()?->end_date ?? today();

        return [
            'doctor_id' => 'required|integer|exists:doctors,doctor_id',
            'start_date' => [
                'required',
                'date',
                'after_or_equal:' . $lastSlotDate,
                'date_format:Y-m-d',
            ],
            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
                'date_format:Y-m-d',
            ]
        ];
    }
}
