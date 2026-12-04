<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegisterClosing extends Model
{
    protected $fillable = [
        'session_id', 'user_id', 'type', 'number', 'sales_by_method',
        'movements_by_method', 'expected_by_method', 'counted_by_method',
        'difference_by_method', 'total_difference', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'sales_by_method' => 'array',
            'movements_by_method' => 'array',
            'expected_by_method' => 'array',
            'counted_by_method' => 'array',
            'difference_by_method' => 'array',
            'total_difference' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    public function session()
    {
        return $this->belongsTo(CashRegisterSession::class, 'session_id');
    }
}
