<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class MedicalOrder extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'medical_record_id',
        'type', // 'lab' or 'radiology'
        'status', // 'pending', 'in_progress', 'completed', 'cancelled'
        'priority', // 'normal' or 'cito'
        'clinical_diagnosis',
        'notes',
        'result_notes',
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

    public function medicalRecord()
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function items()
    {
        return $this->hasMany(MedicalOrderItem::class);
    }
}
