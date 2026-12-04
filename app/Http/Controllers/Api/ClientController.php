<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $query = Client::query()->orderBy('name');
        $term = trim((string) $request->query('q', ''));

        if ($term !== '') {
            $query->where(function ($builder) use ($term) {
                $like = "%{$term}%";
                $builder->where('name', 'like', $like)
                    ->orWhere('identity', 'like', $like)
                    ->orWhere('rtn', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        return response()->json(['data' => $query->limit(100)->get()]);
    }

    public function store(Request $request)
    {
        $client = Client::create($this->validatedData($request));

        return response()->json(['data' => $client], 201);
    }

    public function show(Client $client)
    {
        return response()->json(['data' => $client]);
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validatedData($request));

        return response()->json(['data' => $client->fresh()]);
    }

    public function destroy(Client $client)
    {
        $client->delete();

        return response()->json(['message' => 'Cliente eliminado correctamente.']);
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
