<?php

namespace App\Policies;

use App\Models\User;

class PrescriptionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function index(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function show(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, int $prescriptionId): bool
    {
        return $user->role === 'admin' || $user->appointments()->whereHas('record.prescriptions', function ($q) use ($prescriptionId) {
            $q->where('prescription_id', $prescriptionId);
        })->exists();
    }

    public function delete(User $user, int $prescriptionId): bool
    {
        return $user->role === 'admin' || $user->appointments()->whereHas('record.prescriptions', function ($q) use ($prescriptionId) {
            $q->where('prescription_id', $prescriptionId);
        })->exists();
    }

    public function showForDoctor(User $doctor, int $prescriptionId): bool
    {
        return $doctor->appointments()->whereHas('record.prescriptions', function ($q) use ($prescriptionId) {
            $q->where('prescription_id', $prescriptionId);
        })->exists();
    }

    public function showForPatient(User $patient, int $prescriptionId): bool
    {
        return $patient->appointments()->whereHas('record.prescriptions', function ($q) use ($prescriptionId) {
            $q->where('prescription_id', $prescriptionId);
        })->exists();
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
