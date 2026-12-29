<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class AdminLoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $panelUrl = rtrim((string) Filament::getUrl(), '/');
        $intended = $request->session()->pull('url.intended');

        // Honor intended URLs only when they point inside the admin panel itself,
        // never stale URLs from the end-user app (e.g. /dashboard).
        if (is_string($intended) && ($intended === $panelUrl || str_starts_with($intended, $panelUrl.'/'))) {
            return redirect()->to($intended);
        }

        return redirect()->to($panelUrl);
    }
}
