<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Contract extends Model
{
    use LogsActivity;
    protected $fillable = [
        'hospital_id',
        'service_type',
        'duration_months',
        'start_date',
        'end_date',
        'document_path',
        'notes',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }
}
