<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BodyMetricController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'weight_kg' => ['nullable', 'required_without:waist_cm', 'numeric', 'min:20', 'max:500'],
            'waist_cm' => ['nullable', 'required_without:weight_kg', 'numeric', 'min:30', 'max:300'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        $user->bodyMetrics()->create([
            'measured_at' => today(),
            'weight_kg' => $validated['weight_kg'] ?? null,
            'waist_cm' => $validated['waist_cm'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if (! empty($validated['weight_kg'])) {
            $user->forceFill(['weight_kg' => $validated['weight_kg']])->save();
        }

        return redirect()
            ->route('dashboard', ['tab' => 'historial'])
            ->with('success', 'Medidas guardadas correctamente.');
    }
}
