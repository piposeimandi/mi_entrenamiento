<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Redirect profile visits to the unified mobile profile tab.
     */
    public function edit(Request $request): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => 'perfil']);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $weight = $data['weight_kg'] ?? null;
        unset($data['weight_kg']);

        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($weight !== null && (float) $user->weight_kg !== (float) $weight) {
            $user->bodyMetrics()->create([
                'measured_at' => today(),
                'weight_kg' => $weight,
            ]);
            $user->forceFill(['weight_kg' => $weight])->save();
        }

        return redirect()->route('dashboard', ['tab' => 'perfil'])->with('success', 'Perfil actualizado correctamente.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to('/')->with('status', 'account-deleted');
    }
}
