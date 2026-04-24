<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Tampilkan form login
     */
    public function showLoginForm(Request $request)
    {
        // Redirect jika sudah login
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    /**
     * Proses login
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Coba login
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        $user = Auth::user();

        // Cek akun aktif
        if (!$user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Akun Anda telah dinonaktifkan. Hubungi Super Admin.',
            ]);
        }

        // Cek role harus admin atau super_admin
        if (!in_array($user->role, ['admin', 'super_admin'])) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Akses tidak diizinkan.',
            ]);
        }

        // Perbarui last_login_at
        $user->update(['last_login_at' => now()]);

        // Catat di audit log
        AuditLog::record('login');

        $request->session()->regenerate();

        return $this->redirectByRole($user->role);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        AuditLog::record('logout');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }

    // ── Private ───────────────────────────────────────────────────────────

    private function redirectByRole(string $role): \Illuminate\Http\RedirectResponse
    {
        return match ($role) {
            'super_admin' => redirect()->route('superadmin.dashboard'),
            'admin'       => redirect()->route('admin.dashboard'),
            default       => redirect()->route('login'),
        };
    }
}