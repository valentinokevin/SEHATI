<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\{LoginRequest,WargaLoginRequest};
use App\Models\User;
use App\Services\Auth\{LoginCredentialVerifier,PortalLogin,SessionSecurity};
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class AuthController extends Controller
{
    public function show() { return view('auth.login'); }
    public function doctor() { return view('dokter.login'); }
    public function warga() { return view('auth.warga-login'); }

    public function login(LoginRequest $request, LoginCredentialVerifier $verifier)
    {
        $this->clearPreLogin($request);
        $data = $request->validated();
        return $this->finish($request, $verifier->verifyStaff($data['email'], $data['password']), 'login', 'email', $data['password']);
    }

    public function loginWarga(WargaLoginRequest $request, LoginCredentialVerifier $verifier)
    {
        $this->clearPreLogin($request);
        $data = $request->validated();
        return $this->finish($request, $verifier->verifyWarga($data['nik'], $data['password']), 'warga.login', 'nik', $data['password']);
    }

    private function clearPreLogin(Request $request): void
    {
        // CSRF has already been verified. Never carry a previous kiosk context into login.
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function finish(Request $request, ?User $user, string $route, string $field, #[\SensitiveParameter] string $password)
    {
        if ($user === null) {
            $message = 'Identitas atau kata sandi tidak sesuai.';
            if ($request->expectsJson()) {
                return response()->json(['message'=>$message,'errors'=>[$field=>[$message]]], 422);
            }
            $response = redirect()->route($route)->withErrors([$field=>$message]);
            return $field === 'email' ? $response->withInput(['email'=>$request->validated('email')]) : $response;
        }
        $guard = Auth::guard('web');
        // Preserve Laravel's optional rehash-on-login policy after credential verification.
        try {
            if (config('hashing.rehash_on_login', true)) {
                $guard->getProvider()->rehashPasswordIfRequired($user, ['password'=>$password]);
            }
        } catch (QueryException) {
            throw new RuntimeException('Credential maintenance unavailable.');
        }
        $guard->login($user, false);
        $request->session()->regenerate(true);
        SessionSecurity::start($request, $user);
        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        $route = PortalLogin::forRole($request->user('web')->role);
        SessionSecurity::end($request);
        return redirect()->route($route);
    }

    public function dashboard(Request $request)
    {
        return redirect()->route(match($request->user()->role->value) {
            'WARGA'=>'warga.home','KADER'=>'kader.kiosk.activate','DOKTER'=>'dokter.dashboard',
        });
    }
}
