<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'checkout_account_id',
        'invoice_number',
        'payload',
        'issued_at',
        'modified_at',
        'modified_by',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'issued_at' => 'datetime',
            'modified_at' => 'datetime',
        ];
    }

    public function checkoutAccount()
    {
        return $this->belongsTo(CheckoutAccount::class);
    }

    public function revisions()
    {
        return $this->hasMany(InvoiceRevision::class)->orderBy('created_at');
    }

    public function modifiedBy()
    {
        return $this->belongsTo(User::class, 'modified_by');
    }
}
