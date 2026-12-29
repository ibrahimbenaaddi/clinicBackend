<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slot = AppointmentSlot::factory()->create();
        $patient_id = Patient::factory()->forUser(['role' => 'patient'])->create()->patient_id;
        $slot->update(['booked_count' => $slot->booked_count + 1]);

        return [
            'patient_id' => $patient_id,
            'doctor_id' => $slot->doctor_id,
            'slot_id' => $slot->slot_id,
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'reason_for_visit' => $this->faker->text(1000),
            'appointment_date' => $slot->end_date,
        ];
    }

    /**
     * Slot for a specific doctor.
     */
    public function forDoctor(Doctor $doctor): static
    {
        $slot = AppointmentSlot::factory()->forDoctor($doctor)->create();
        return $this->state(fn() => [
            'doctor_id' => $slot->doctor_id,
            'slot_id' => $slot->slot_id,
        ]);
    }

    /**
     * Slot for a specific patient.
     */
    public function forPatient(Patient $patient): static
    {
        return $this->state(fn() => [
            'patient_id' => $patient->patient_id,
        ]);
    }

    public function sameSlot(): static
    {
        $slot = AppointmentSlot::factory()->create();
        $slot->update(['booked_count' => $slot->booked_count + 1]);
        return $this->state(fn() => [
            'doctor_id' => $slot->doctor_id,
            'slot_id' => $slot->slot_id,
            'appointment_date' => $slot->end_date,
        ]);
    }
}
