<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Support\CustomerDeviceToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a customer in again from their device token when the session no longer has them (CustomerDeviceToken), on
 * every web request, Livewire's included. A cookie whose token is unknown, revoked or belongs to a blocked customer is
 * removed.
 */
final readonly class SignInCustomerFromDeviceToken
{
    public function __construct(private CustomerDeviceToken $deviceToken) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasCookie(CustomerDeviceToken::COOKIE) && ! Auth::guard('customer')->check()) {
            $customer = $this->deviceToken->customerFrom($request);

            if ($customer === null) {
                $this->deviceToken->forget();
            } else {
                Auth::guard('customer')->login($customer);
            }
        }

        return $next($request);
    }
}
