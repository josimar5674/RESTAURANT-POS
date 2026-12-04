<?php

namespace App\Http\Controllers;

use App\Models\TrustedDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrustedDeviceController extends Controller
{
    public function index(): View
    {
        $devices = TrustedDevice::with(['registeredBy', 'lastUser'])
            ->orderByDesc('last_seen_at')
            ->orderByDesc('created_at')
            ->get();

        return view('trusted-devices.index', compact('devices'));
    }

    public function destroy(TrustedDevice $trustedDevice): RedirectResponse
    {
        $trustedDevice->delete();

        return redirect()
            ->route('trusted-devices.index')
            ->with('success', 'El dispositivo ya no está autorizado.');
    }
}
