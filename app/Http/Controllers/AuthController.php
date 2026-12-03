<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        if(Auth::attempt($data)) {
            $request->session()->regenerate();

            // Vraca admina na stranicu koju je hteo da otvori pre prijave
            // (npr. link iz mejla ka rezervaciji u kalendaru), inace na kontrolnu tablu
            return redirect()->intended(route('admin.dashboard'));
        }
        return back()->withErrors([
            'username' => 'Pogrešno korisničko ime ili lozinka.',
        ])->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
