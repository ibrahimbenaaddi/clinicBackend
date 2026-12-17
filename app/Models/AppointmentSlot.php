<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AppointmentSlot extends Model
{
    use SoftDeletes, HasFactory;

    protected $table = 'appointment_slots';
    protected $primaryKey = 'slot_id';

    protected $fillable = [
        'doctor_id',
        'start_date',
        'end_date',
        'status',
        'booked_count',
        'max_patients'
    ];

    protected function casts(): array
    {
        return [
            'booked_count' => 'integer',
            'max_patients' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date'   => 'date:Y-m-d',
        ];
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class, 'doctor_id', 'doctor_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'slot_id', 'slot_id');
    }

    public function isExpired(): bool
    {
        return  $this->end_date->copy()->endOfDay()->isPast();
    }

    public function max_patients_per_day(array $credentials): array|false
    {
        // Maximum 40 patients per day: 60% morning, 40% afternoon
        $patientsPerDay = 40;
        $patientsPerMorning = $patientsPerDay * 0.6;

        $appointmentDate = $credentials['appointment_date'];

        $appointments = $this->appointments()->where('status', '!=', 'cancelled')->whereDate('appointment_date', $appointmentDate);

        $totalToday = (clone $appointments)->count();

        if ($totalToday >= $patientsPerDay) {
            return false;
        }

        $morningCount = (clone $appointments)->where('start_time', '08:00:00')->count();

        if ($morningCount < $patientsPerMorning) {
            $credentials['start_time'] = '08:00:00';
            $credentials['end_time'] = '12:00:00';
            return $credentials;
        } else {
            $credentials['start_time'] = '13:00:00';
            $credentials['end_time'] = '16:00:00';
            return $credentials;
        }
    }

    protected static function boot()
    {
        parent::boot();

        static::updating(function (AppointmentSlot $slot) {
            if ($slot->booked_count === $slot->max_patients) {
                $slot->status = 'full';
            }
            if ($slot->booked_count < $slot->max_patients && $slot->getOriginal('status') === 'full') {
                $slot->status = 'available';
            }
        });
    }
}
