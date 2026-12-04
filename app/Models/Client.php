<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = [
        'name', 'identity', 'document_type', 'email', 'document_expiry_date',
        'rtn', 'gender', 'birth_date', 'exempt_cc_number',
        'exonerated_cr_number', 'sag_registration_number', 'tax_exempt',
    ];

    protected function casts(): array
    {
        return [
            'document_expiry_date' => 'date',
            'birth_date' => 'date',
            'tax_exempt' => 'boolean',
        ];
    }
}
