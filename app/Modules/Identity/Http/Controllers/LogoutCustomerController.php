<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Support\CustomerDeviceToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs the customer out, deletes this device's token and starts a fresh session (roadmap D13.1).
 */
final class LogoutCustomerController
{
    public function __invoke(Request $request, CustomerDeviceToken $deviceToken): RedirectResponse
    {
        $deviceToken->revoke($request);
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
