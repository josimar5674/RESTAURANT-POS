<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Printer;

class PrinterController extends Controller
{
    public function index()
    {
        return response()->json([
            'printers' => Printer::query()
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'ip_address', 'port', 'paper_width_mm', 'opens_cash_drawer']),
        ]);
    }
}
