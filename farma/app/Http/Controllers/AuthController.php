<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function loginForma()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('auth.login');
    }

    public function loginSnimi(Request $request)
    {
        $request->validate([
            'email'    => 'required|string|email',
            'password' => 'required|string',
        ], [
            'email.required'    => 'Upiši email.',
            'email.email'       => 'Email nije ispravno upisan.',
            'password.required' => 'Upiši lozinku.',
        ]);

        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Vrati na stranicu s koje je poslan na prijavu, osim ako je njegova uloga ne smije otvoriti
            foreach ($request->session()->pull('prijava_uloge', []) as $uloga) {
                if (!RoleMiddleware::dozvoljeno($request->user(), $uloga)) {
                    $request->session()->forget('url.intended');
                    break;
                }
            }

            return redirect()->intended(route('home'));
        }

        return back()->withErrors(['email' => 'Pogrešan email ili lozinka.'])->onlyInput('email', 'remember');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
