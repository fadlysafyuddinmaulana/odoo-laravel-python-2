<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'odoo_id',
        'name',
        'price',
        'stock',
        'image',
    ];
}
