<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Printer extends Model
{
    protected $fillable = [
        'name',
        'ip_address',
        'port',
        'paper_width_mm',
        'active',
        'opens_cash_drawer',
    ];

    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'paper_width_mm' => 'integer',
            'active' => 'boolean',
            'opens_cash_drawer' => 'boolean',
        ];
    }
}
