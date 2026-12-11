<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AuthController extends Controller {
    public function show() { return view('auth.login'); }
    public function doctor() { return view('dokter.login'); }

    public function login(LoginRequest $request)
    {
        if (!Auth::attempt($request->validated())) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Email atau kata sandi tidak sesuai.',
                ])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request) {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('login');
    }
    public function dashboard(Request $request) { return redirect()->route(match($request->user()->role->value) {
        'WARGA'=>'warga.home','KADER'=>'kader.kiosk.activate','DOKTER'=>'dokter.dashboard',
    }); }
}
