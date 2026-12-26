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

    public function showForPatient(User $patient, int $recordId): bool
    {
        return $patient->appointments()->whereHas('record', function ($q) use ($recordId){
            $q->where('record_id', $recordId);
        })->exists();
    }

    public function showForDoctor(User $doctor, int $recordId): bool
    {
        return $doctor->appointments()->whereHas('record', function ($q) use ($recordId){
            $q->where('record_id', $recordId);
        })->exists();
    }

    public function update(User $user, int $recordId): bool
    {
        return $user->role === 'admin' || $user->appointments()->whereHas('record', function ($q) use ($recordId){
            $q->where('record_id', $recordId);
        })->exists();
    }

    public function delete(User $user, int $recordId): bool
    {
        return $user->role === 'admin' || $user->appointments()->whereHas('record', function ($q) use ($recordId){
            $q->where('record_id', $recordId);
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