<?php

namespace App\Policies;

use App\Models\AppointmentSlot;
use App\Models\User;

class AppointmentSlotPolicy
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
    public function show(User $user, AppointmentSlot $slot): bool
    {
        return $user->role === 'admin' || $slot->doctor_id === $user->doctor_id;
    }

    public function update(User $user, int $slotId): bool
    {
        return $user->role === 'admin' || $user->appointmentSlots()->where('slot_id', $slotId)->exists();
    }

    public function destroy(User $user, int $slotId): bool
    {
        return $user->role === 'admin' || $user->appointmentSlots()->where('slot_id', $slotId)->exists();
    }
    public function getAllByDoctor(User $doctor, int $doctorId)
    {
        return $doctor->doctor_id === $doctorId;
    }
}
