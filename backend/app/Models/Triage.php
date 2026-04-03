<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Triage extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'appointment_id',
        'blood_pressure',
        'temperature',
        'heart_rate',
        'complaint',
        'created_by',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
