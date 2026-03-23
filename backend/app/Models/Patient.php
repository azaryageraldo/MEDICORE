<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Patient extends Model
{
    use LogsActivity;
    use HasFactory;

    protected $fillable = [
        'hospital_id',
        'medical_record_number',
        'nik',
        'name',
        'dob',
        'gender',
        'address',
        'phone',
        'blood_type',
        'guarantor',
        'status'
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
