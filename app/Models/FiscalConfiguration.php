<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FiscalConfiguration extends Model
{
    protected $table = 'configuracion_fiscal';

    protected $fillable = [
        'nombre_negocio',
        'razon_social',
        'rtn',
        'direccion',
        'telefono',
        'serie',
        'correo',
        'cai',
        'factura_inicio',
        'factura_fin',
        'siguiente_numero',
        'fecha_limite',
        'logo',
        'rango_autorizado',
        'propina_sugerida',
        'precuenta_habilitada',
    ];

    protected function casts(): array
    {
        return [
            'fecha_limite' => 'date',
            'propina_sugerida' => 'decimal:2',
            'precuenta_habilitada' => 'boolean',
        ];
    }
}
