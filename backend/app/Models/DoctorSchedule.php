<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class DoctorSchedule extends Model
{
    use LogsActivity;
    protected $fillable = [
        'hospital_id',
        'doctor_id',
        'day',
        'start_time',
        'end_time',
        'max_patients',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }
}
