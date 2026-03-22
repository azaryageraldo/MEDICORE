<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Invoice extends Model
{
    use LogsActivity;
    protected $fillable = [
        'hospital_id',
        'amount',
        'description',
        'due_date',
        'proof_path',
        'status',
        'verified_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'verified_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }
}
