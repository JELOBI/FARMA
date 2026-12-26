<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Telegram webhook se autentificira putem X-Telegram-Bot-Api-Secret-Token headera,
        // pa ne treba CSRF token.
        $middleware->validateCsrfTokens(except: [
            'telegram/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // JSON greške za api/* i za sve AJAX pozive koji traže JSON
        // (režim štale, RFID uparivanje, inline izmjene) — inače bi greška
        // validacije vratila redirect na HTML stranicu.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Prijava i odjava: istekla stranica (419) ili previše pokušaja (429)
        // vraćaju na prijavu s porukom, umjesto engleske stranice s greškom.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $poruka = match ($e->getStatusCode()) {
                419     => 'Stranica je predugo stajala otvorena. Pokušaj ponovo.',
                429     => 'Previše pokušaja. Sačekaj minutu, pa pokušaj ponovo.',
                default => null,
            };

            if (!$poruka || $request->expectsJson() || !$request->isMethod('POST') || !$request->is('login', 'logout')) {
                return null;
            }

            return redirect()->route('login')
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => $poruka]);
        });
    })->create();
