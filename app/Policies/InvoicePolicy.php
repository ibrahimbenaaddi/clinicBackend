<?php

namespace App\Policies;

use App\Models\User;

class InvoicePolicy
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

    public function update(User $user, int $invoiceId): bool
    {
        return $user->role === 'admin' || $user->appointments()->whereHas('invoices', function ($q) use($invoiceId) {
                $q->where('invoice_id', $invoiceId);
        })->exists();
    }
    /**
     * Determine whether the user can delete the model.
     */
    public function destroy(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function showForPatient(User $patient, int $invoiceId): bool
    {
        return $patient->appointments()->whereHas('invoices', function ($q) use($invoiceId) {
                $q->where('invoice_id', $invoiceId);
        })->exists();
    }

    public function showForDoctor(User $doctor, int $invoiceId): bool
    {
        return $doctor->appointments()->whereHas('invoices', function ($q) use($invoiceId) {
                $q->where('invoice_id', $invoiceId);
        })->exists();
    }

    public function getAllByPatient(User $patient, int $patientId): bool
    {
        return $patient->patient_id === $patientId;
    }

    public function getAllByDoctor(User $doctor, int $doctorId): bool
    {
        return $doctor->doctor_id === $doctorId;
    }
}