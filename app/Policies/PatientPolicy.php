<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class PatientPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function indexForAdmin(User $admin): bool
    {
        return $admin->role === 'admin';
    }

    public function show(User $user, int $patientId): bool
    {
        return $user->role === 'admin' || $user->patient_id === $patientId;
    }

    public function showForDoctor(User $doctor, int $patientId): bool
    {
        return Appointment::where('doctor_id', $doctor->doctor_id)
            ->where('patient_id', $patientId)
            ->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function store(User $user): bool
    {
        return $user->role === 'admin';
    }
    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, int $patientId): bool
    {
        return $user->role === 'admin' || $user->patient_id === $patientId;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function destroy(User $user, int $patientId): bool
    {
        return $user->role === 'admin' || $user->patient_id === $patientId;
    }
}
