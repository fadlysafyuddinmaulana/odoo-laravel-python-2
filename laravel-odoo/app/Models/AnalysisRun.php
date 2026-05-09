<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalysisRun extends Model
{
    protected $fillable = [
        'source',
        'status',
        'total_products',
        'ok_stock',
        'low_stock',
        'empty_stock',
        'message',
        'ran_at',
        'products_data',
    ];

    protected $casts = [
        'ran_at' => 'datetime',
        'products_data' => 'json',
    ];
}
