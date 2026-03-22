<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Medicine extends Model
{
    use LogsActivity;
    use HasFactory;

    protected $fillable = [
        'hospital_id',
        'name',
        'category',
        'unit',
        'description',
        'price',
        'stock',
        'minimum_stock',
        'batch_number',
        'expired_date',
        'supplier'
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class);
    }
}
