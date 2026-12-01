<?php

namespace App\Http\Controllers;

use App\Services\AuthProviderStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Serves the public landing page and the authenticated user dashboard.
 */
class DashboardController extends Controller
{
    /**
     * Public landing page (`/`): lists all 4 authentication methods and their
     * live configuration status (Ready / Local Demo Mock / Needs .env Keys).
     */
    public function welcome(AuthProviderStatus $status): View
    {
        return view('welcome', [
            'providers' => $status->all(),
        ]);
    }

    /**
     * Authenticated dashboard (`/dashboard`): displays the user's profile,
     * whether they have a local password, and controls to link/unlink OAuth providers.
     */
    public function index(AuthProviderStatus $status): View
    {
        $user = Auth::user();

        return view('dashboard', [
            'user' => $user,
            'providers' => $status->all(),
            'connectedProviders' => $user->connectedProviders(),
        ]);
    }
}
