<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use App\Models\OrderItemPrinterJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrinterController extends Controller
{
    public function index(): View
    {
        $printers = Printer::orderBy('name')->get();

        return view('printers.index', compact('printers'));
    }

    public function store(Request $request): RedirectResponse
    {
        Printer::create($this->validatedPrinter($request));

        return redirect()->route('printers.index')
            ->with('success', 'Impresora agregada correctamente.');
    }

    public function update(Request $request, Printer $printer): RedirectResponse
    {
        $printer->update($this->validatedPrinter($request, $printer));

        return redirect()->route('printers.index')
            ->with('success', 'Impresora actualizada correctamente.');
    }

    public function destroy(Printer $printer): RedirectResponse
    {
        $hasPendingJobs = OrderItemPrinterJob::query()
            ->where('printer_id', $printer->id)
            ->whereIn('status', ['pending', 'failed'])
            ->exists();

        if ($hasPendingJobs) {
            return redirect()->route('printers.index')
                ->with('error', 'Esta impresora tiene comandas pendientes. Actívala y reintenta la impresión antes de eliminarla.');
        }

        $printer->delete();

        return redirect()->route('printers.index')
            ->with('success', 'Impresora eliminada correctamente.');
    }

    private function validatedPrinter(Request $request, ?Printer $printer = null): array
    {
        $uniqueAddress = Rule::unique('printers')
            ->where(fn ($query) => $query->where('port', $request->input('port')));

        if ($printer) {
            $uniqueAddress->ignore($printer->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'ip_address' => [
                'required',
                'ip',
                'max:45',
                $uniqueAddress,
            ],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'paper_width_mm' => ['required', 'integer', 'in:58,80'],
            'active' => ['required', 'boolean'],
            'opens_cash_drawer' => ['nullable', 'boolean'],
        ]);
    }
}
