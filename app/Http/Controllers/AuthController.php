<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** UC-01 Registrasi, UC-02 Login, UC-03 Logout. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [], ['password' => 'password']);

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email atau password tidak sesuai.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        // Arahkan sesuai role (Sequence UC-02).
        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('success', 'Selamat datang, Admin.');
        }

        return redirect()->intended(route('home'))->with('success', 'Selamat datang kembali, '.Auth::user()->name.'.');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        // Role default: wisatawan (KF-01). Password di-hash otomatis (cast 'hashed').
        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'role' => User::ROLE_WISATAWAN,
        ]);

        // UC-01 langkah 5–6: tampilkan pesan berhasil lalu arahkan ke halaman Login.
        return redirect()->route('login')
            ->with('success', 'Registrasi berhasil. Akun Wisatawan sudah dibuat — silakan login.')
            ->withInput(['email' => $data['email']]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Kamu telah keluar.');
    }
}
