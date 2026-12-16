<?php

namespace Database\Factories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'specialization' => $this->faker->randomElement([
                'cardiology',
                'dermatology',
                'neurology',
                'pediatrics',
                'orthopedics',
                'ophthalmology',
            ]),
            'license_number' => strtoupper($this->faker->bothify('LIC####??')),
            'phone' => $this->faker->phoneNumber(),
        ];
    }
}
