<?php

namespace App\Http\Controllers;

use App\Models\FiscalConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FiscalConfigurationController extends Controller
{
    public function showForPos()
    {
        $configuration = FiscalConfiguration::query()->first();

        if (!$configuration) {
            return response()->json(['configuration' => null]);
        }

        return response()->json([
            'configuration' => [
                'nombre_negocio' => $configuration->nombre_negocio,
                'razon_social' => $configuration->razon_social,
                'rtn' => $configuration->rtn,
                'direccion' => $configuration->direccion,
                'telefono' => $configuration->telefono,
                'correo' => $configuration->correo,
                'propina_sugerida' => (float) $configuration->propina_sugerida,
                'precuenta_habilitada' => (bool) $configuration->precuenta_habilitada,
                'logo_url' => $configuration->logo
                    ? '/storage/' . ltrim($configuration->logo, '/')
                    : null,
            ],
        ]);
    }

    public function edit()
    {
        $configuration = FiscalConfiguration::query()->first()
            ?? new FiscalConfiguration();

        return view('fiscal-configuration.edit', compact('configuration'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nombre_negocio' => ['required', 'string', 'max:255'],
            'razon_social' => ['nullable', 'string', 'max:255'],
            'rtn' => ['required', 'string', 'max:255'],
            'direccion' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:255'],
            'serie' => ['nullable', 'string', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'cai' => ['required', 'string', 'max:255'],
            'factura_inicio' => ['required', 'string', 'max:255'],
            'factura_fin' => ['required', 'string', 'max:255'],
            'siguiente_numero' => ['required', 'string', 'max:255'],
            'fecha_limite' => ['required', 'date'],
            'propina_sugerida' => ['required', 'numeric', 'min:0', 'max:100'],
            'precuenta_habilitada' => ['required', 'boolean'],
            'rango_autorizado' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $configuration = FiscalConfiguration::query()->first()
            ?? new FiscalConfiguration();
        $oldLogo = $configuration->logo;
        $removeLogo = $request->boolean('remove_logo');

        unset($validated['logo'], $validated['remove_logo']);
        $configuration->fill($validated);

        if ($request->hasFile('logo')) {
            $configuration->logo = $request->file('logo')->store('fiscal', 'public');
        } elseif ($removeLogo) {
            $configuration->logo = null;
        }

        $configuration->save();

        if ($oldLogo && $oldLogo !== $configuration->logo) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()
            ->route('fiscal-configuration.edit')
            ->with('success', 'Configuración fiscal guardada correctamente.');
    }
}
