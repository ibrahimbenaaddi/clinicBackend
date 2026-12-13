<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'appointments';
    protected $primaryKey = 'appointment_id';

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'slot_id',
        'start_time',
        'end_time',
        'appointment_date',
        'status',
        'reason_for_visit',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime:H:i:s',
            'end_time' => 'datetime:H:i:s',
            'appointment_date' => 'date:Y-m-d',
        ];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class, 'doctor_id', 'doctor_id');
    }

    public function record()
    {
        return $this->hasOne(MedicalRecord::class, 'appointment_id', 'appointment_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'appointment_id', 'appointment_id');
    }

    public function appointmentSlot()
    {
        return $this->belongsTo(AppointmentSlot::class, 'slot_id', 'slot_id');
    }
}
