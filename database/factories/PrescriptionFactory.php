<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prescription>
 */
class PrescriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = $this->faker->dateTimeBetween('2027-04-01', '2027-10-01')->format('Y-m-d H:i:s');
        $record_id = MedicalRecord::factory()->create()->record_id;
        return [
            'record_id' => $record_id,
            'medication_name' => $this->faker->text(255),
            'instructions' =>  $this->faker->text(255),
            'created_at' => $date, // to avoid conflict in latest() in test
            'updated_at' => $date,
        ];
    }

    /**
     * Prescription for a specific doctor.
     */
    public function forDoctor(Doctor $doctor): static
    {
        return $this->state(fn() => [
            'record_id' => MedicalRecord::factory()->forDoctor($doctor)->create()->record_id,

        ]);
    }

    /**
     * Prescription for a specific patient.
     */
    public function forPatient(Patient $patient): static
    {
        return $this->state(fn() => [
            'record_id' => MedicalRecord::factory()->forPatient($patient)->create()->record_id,
        ]);
    }
}
