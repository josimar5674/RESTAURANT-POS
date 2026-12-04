<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegisterMovement extends Model
{
    protected $fillable = [
        'session_id', 'user_id', 'payment_method_id', 'type',
        'amount', 'delivered', 'change', 'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'delivered' => 'decimal:2',
            'change' => 'decimal:2',
        ];
    }

    public function session()
    {
        return $this->belongsTo(CashRegisterSession::class, 'session_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
