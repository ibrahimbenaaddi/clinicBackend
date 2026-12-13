<?php

namespace App\Policies;

use App\Models\User;

class MedicalRecordPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function index(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function getAllByDoctor(User $doctor, int $doctorId)
    {
        return $doctor->doctor_id === $doctorId;
    }

    public function getAllByPatient(User $patient, int $patientId)
    {
        return $patient->patient_id === $patientId;
    }
}