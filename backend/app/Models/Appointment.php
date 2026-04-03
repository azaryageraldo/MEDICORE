<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Appointment extends Model
{
    use LogsActivity;
    use HasFactory;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'doctor_schedule_id',
        'poly_assigned',
        'appointment_date',
        'queue_number',
        'status',
        'complaint',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function schedule()
    {
        return $this->belongsTo(DoctorSchedule::class, 'doctor_schedule_id');
    }

    public function medicalRecord()
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function triage()
    {
        return $this->hasOne(Triage::class);
    }

    public function billing()
    {
        return $this->hasOne(Billing::class);
    }
}
