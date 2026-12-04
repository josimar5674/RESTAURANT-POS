<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index()
    {
        $clients = Client::query()->orderBy('name')->get();

        return view('clients.index', compact('clients'));
    }

    public function create()
    {
        return view('clients.form', ['client' => new Client()]);
    }

    public function store(Request $request)
    {
        Client::create($this->validatedData($request));

        return redirect()->route('clients.index')->with('success', 'Cliente creado correctamente.');
    }

    public function edit(Client $client)
    {
        return view('clients.form', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validatedData($request));

        return redirect()->route('clients.index')->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(Client $client)
    {
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Cliente eliminado correctamente.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'identity' => ['nullable', 'string', 'max:50'],
            'document_type' => ['nullable', 'in:identidad,pasaporte,carnet_residencia'],
            'email' => ['nullable', 'email', 'max:255'],
            'document_expiry_date' => ['nullable', 'date'],
            'rtn' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'in:masculino,femenino,otro'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'exempt_cc_number' => ['nullable', 'string', 'max:100'],
            'exonerated_cr_number' => ['nullable', 'string', 'max:100'],
            'sag_registration_number' => ['nullable', 'string', 'max:100'],
            'tax_exempt' => ['nullable', 'boolean'],
        ]) + ['tax_exempt' => $request->boolean('tax_exempt')];
    }
}
