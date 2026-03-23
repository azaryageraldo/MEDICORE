<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class MedicalRecord extends Model
{
    use LogsActivity;
    use HasFactory;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'appointment_id',
        'initial_complaint',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'diagnosis',
        'icd10_code',
        'action_taken',
        'icd9_code',
        'created_by',
        'updated_by',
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

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function attachments()
    {
        return $this->hasMany(MedicalRecordAttachment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function prescription()
    {
        return $this->hasOne(Prescription::class);
    }
}
