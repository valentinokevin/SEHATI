<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\Auth\SessionSecurity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show() { return view('auth.login'); }
    public function doctor() { return view('dokter.login'); }

    public function login(LoginRequest $request)
    {
        // CSRF already checked by web middleware. Discard pre-login kiosk context.
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if (!Auth::guard('web')->attempt($request->validated(), false)) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->withInput($request->only('email'));
        }
        $request->session()->regenerate(true);
        SessionSecurity::start($request, Auth::guard('web')->user());
        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        SessionSecurity::end($request);
        return redirect()->route('login');
    }

    public function dashboard(Request $request)
    {
        return redirect()->route(match($request->user()->role->value) {
            'WARGA'=>'warga.home','KADER'=>'kader.kiosk.activate','DOKTER'=>'dokter.dashboard',
        });
    }
}
