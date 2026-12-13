<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function index(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Determine whether the user can view the model.
     */
    public function show(User $user, Appointment $appointment): bool
    {
        return $user->role === 'admin' || $appointment->patient_id === $user->patient_id;
    }
    
    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function destroy(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function getAllByPatient(User $patient, int $patientId): bool
    {
        return $patient->patient_id === $patientId;
    }

    public function cancelAppointment(User $patient, int $patientId): bool
    {
        return $patient->patient_id === $patientId;
    }

    public function getAllByDoctor(User $doctor, int $doctorId): bool
    {
        return $doctor->doctor_id === $doctorId;
    }

    public function updateStatusByDoctor(User $doctor, int $doctorId): bool
    {
        return $doctor->doctor_id === $doctorId;
    }

    public function showForDoctor(User $doctor, int $doctorId): bool
    {
        return $doctor->doctor_id === $doctorId;
    }
}
