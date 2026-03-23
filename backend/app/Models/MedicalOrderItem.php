<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'medical_order_id',
        'test_name',
        'notes',
        'result',
    ];

    public function medicalOrder()
    {
        return $this->belongsTo(MedicalOrder::class);
    }
}
