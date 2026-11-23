<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** UC-01 Registrasi, UC-02 Login, UC-03 Logout. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        // Validasi + verifikasi ke database + pembatasan percobaan (LoginRequest).
        $request->authenticate();

        // Cegah session fixation: ID sesi baru setelah login.
        $request->session()->regenerate();

        // Arahkan sesuai role (Sequence UC-02).
        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('success', __('Selamat datang, Admin.'));
        }

        return redirect()->intended(route('home'))->with('success', __('Selamat datang kembali, :name.', ['name' => Auth::user()->name]));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        // Role default: wisatawan (KF-01) - role TIDAK diambil dari input sehingga tidak bisa
        // mendaftar sebagai admin. Password di-hash otomatis (cast 'hashed', KNF-01).
        DB::transaction(fn () => User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'role' => User::ROLE_WISATAWAN,
        ]));

        // UC-01 langkah 5–6: tampilkan pesan berhasil lalu arahkan ke halaman Login.
        return redirect()->route('login')
            ->with('success', __('Registrasi berhasil. Akun Wisatawan sudah dibuat, silakan login.'))
            ->withInput(['email' => $data['email']]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', __('Kamu telah keluar.'));
    }
}
