<?php

namespace Database\Factories;

use App\Models\AppointmentSlot;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<AppointmentSlot>
 */
class AppointmentSlotFactory extends Factory
{
    protected $model = AppointmentSlot::class;

    public function definition(): array
    {
        $start = Carbon::instance($this->faker->dateTimeBetween('now', '+2 months'));
        $end = (clone $start)->addDays($this->faker->numberBetween(0, 7));
        $days = (int) $start->diffInDays($end) + 1;
        $maxPatients = 40 * $days;
        $doctor_id = Doctor::factory()->forUser(['role' => 'doctor'])->create()->doctor_id;

        return [
            'doctor_id'    => $doctor_id,
            'start_date'   => $start->toDateString(),
            'end_date'     => $end->toDateString(),
            'status'       => 'available',
            'booked_count' => 0,
            'max_patients' => $maxPatients,
        ];
    }

    /**
     * Slot for a specific doctor.
     */
    public function forDoctor(Doctor $doctor): static
    {
        return $this->state(fn() => [
            'doctor_id' => $doctor->doctor_id,
        ]);
    }

    public function fullSlot(): static
    {
        $start = Carbon::instance($this->faker->dateTimeBetween('now', '+2 months'));
        $end = (clone $start)->addDays($this->faker->numberBetween(0, 7));
        $days = (int) $start->diffInDays($end) + 1;
        $maxPatients = 40 * $days;
        return $this->state(fn() => [
            'status' => 'full',
            'booked_count' => $maxPatients,
            'max_patients' => $maxPatients,
        ]);
    }

    public function blockedSlot(): static
    {
        return $this->state(fn() => [
            'status' => 'blocked',
        ]);
    }

    public function expiredSlot(): static
    {
        $start = Carbon::instance($this->faker->dateTimeBetween('2025-01-01', '2025-12-01'));
        $end = (clone $start)->addDays($this->faker->numberBetween(0, 7));
        $days = (int) $start->diffInDays($end) + 1;
        $maxPatients = 40 * $days;
        return $this->state(fn() => [
            'start_date'   => $start->toDateString(),
            'end_date'     => $end->toDateString(),
            'max_patients' => $maxPatients,
        ]);
    }

}
