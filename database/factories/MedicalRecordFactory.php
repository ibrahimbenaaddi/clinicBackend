<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalRecord>
 */
class MedicalRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = $this->faker->dateTimeBetween('2027-04-01', '2027-10-01')->format('Y-m-d H:i:s');
        $appointment = Appointment::factory()->create();
        return [
            'appointment_id' => $appointment->appointment_id,
            'diagnosis_code' => $this->faker->text(50),
            'clinical_notes' => $this->faker->sentence(),
            'symptoms' => $this->faker->sentence(),
            'created_at' => $date, // to avoid conflict in latest() in test
            'updated_at' => $date,
        ];
    }

    /**
     * Record for a specific doctor.
     */
    public function forDoctor(Doctor $doctor): static
    {
        $appointment = Appointment::factory()->forDoctor($doctor)->create();
        return $this->state(fn() => [
            'appointment_id' => $appointment->appointment_id,
        ]);
    }

    /**
     * Record for a specific patient.
     */
    public function forPatient(Patient $patient): static
    {
        $appointment = Appointment::factory()->forPatient($patient)->create();
        return $this->state(fn() => [
            'appointment_id' => $appointment->appointment_id,
        ]);
    }
}
