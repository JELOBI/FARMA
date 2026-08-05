<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Provjera uloge korisnika.
     * Upotreba: role:admin  |  role:farmer  |  role:worker
     */
    public function handle(Request $request, Closure $next, string $role = 'worker')
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        $allowed = match ($role) {
            'admin'  => $user->isAdmin(),
            'farmer' => $user->isFarmer(),
            default  => $user->isWorker(),
        };

        if (!$allowed) {
            abort(403, 'Nemate dozvolu za ovu stranicu.');
        }

        return $next($request);
    }
}
