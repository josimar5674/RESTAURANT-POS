<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegisterSession extends Model
{
    protected $fillable = [
        'number', 'register_name', 'business_date', 'status',
        'opened_by', 'opened_at', 'closed_at', 'opening_balances',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_balances' => 'array',
        ];
    }

    public function movements()
    {
        return $this->hasMany(CashRegisterMovement::class, 'session_id');
    }

    public function closings()
    {
        return $this->hasMany(CashRegisterClosing::class, 'session_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'cash_register_session_id');
    }
}
