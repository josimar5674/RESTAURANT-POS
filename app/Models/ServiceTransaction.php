<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceTransaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'trace_id', 'user_id', 'route_name', 'action', 'endpoint', 'http_method',
        'status_code', 'result', 'duration_ms', 'route_params', 'request_fields', 'response_fields',
        'summary', 'exception_class', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'route_params' => 'array',
            'request_fields' => 'array',
            'response_fields' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
