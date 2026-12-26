<?php

namespace App\Http\Middleware;

use App\Models\User;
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
            // Obična stranica: zapamti je (i uloge koje traži) da se otvori poslije prijave
            if ($request->isMethod('GET') && !$request->expectsJson()) {
                $request->session()->put('prijava_uloge', self::ulogeRute($request));

                return redirect()->guest(route('login'));
            }

            return redirect()->route('login');
        }

        if (!self::dozvoljeno(Auth::user(), $role)) {
            abort(403, 'Nemate dozvolu za ovu stranicu.');
        }

        return $next($request);
    }

    public static function dozvoljeno(User $user, string $role): bool
    {
        return match ($role) {
            'admin'  => $user->isAdmin(),
            'farmer' => $user->isFarmer(),
            default  => $user->isWorker(),
        };
    }

    /** Sve uloge koje ruta traži, npr. ['worker', 'farmer'] kad su grupe ugniježđene. */
    private static function ulogeRute(Request $request): array
    {
        return collect($request->route()?->gatherMiddleware() ?? [])
            ->filter(fn ($m) => is_string($m) && str_starts_with($m, 'role:'))
            ->map(fn ($m) => substr($m, 5))
            ->values()
            ->all();
    }
}
