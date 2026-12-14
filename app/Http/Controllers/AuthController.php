<?php

namespace App\Http\Controllers;

use App\Mail\KodeSandi;
use App\Models\User;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    private const KODE_MENIT = 15;

    // ---------- Masuk / keluar ----------

    public function formMasuk(): View
    {
        return view('auth.masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identitas' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        $kunci = 'masuk|'.Str::lower($data['identitas']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return $this->gagalMasuk($request, 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');
        }

        $user = User::cariByIdentitas($data['identitas']);

        // Selalu melakukan satu operasi hash agar waktu respons tidak membocorkan keberadaan akun.
        $cocok = $user
            ? Hash::check($data['password'], $user->password)
            : (Hash::make($data['password']) && false);

        if (! $cocok) {
            RateLimiter::hit($kunci, 300);

            return $this->gagalMasuk($request, 'NIM/NIDN, email, atau kata sandi salah.');
        }

        if (! $user->aktif) {
            return $this->gagalMasuk($request, 'Akunmu dinonaktifkan. Hubungi admin.');
        }

        RateLimiter::clear($kunci);
        Auth::login($user);
        $request->session()->regenerate();

        return $user->adalahAdmin()
            ? redirect()->intended(route('admin.ringkasan'))
            : redirect()->intended(route('beranda'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function gagalMasuk(Request $request, string $pesan): RedirectResponse
    {
        return back()->withInput($request->only('identitas'))->with('galat', $pesan);
    }

    // ---------- Daftar ----------

    public function formDaftar(): View
    {
        return view('auth.daftar', ['peran' => old('peran', 'mahasiswa')]);
    }

    public function daftar(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'nomor_induk' => trim((string) $request->input('nomor_induk')),
        ]);

        $data = $request->validate([
            'peran' => ['required', Rule::in(['mahasiswa', 'dosen'])], // admin tidak bisa mendaftar sendiri
            'nomor_induk' => ['required', 'digits_between:8,20', 'unique:users,nomor_induk'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'setuju' => ['accepted'],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        User::create([
            'peran' => $data['peran'],
            'nomor_induk' => $data['nomor_induk'],
            'email' => $data['email'],
            'password' => $data['password'], // di-hash oleh cast
        ]);

        return redirect()->route('login')->with('status', 'Akun dibuat. Silakan masuk.');
    }

    // ---------- Lupa kata sandi ----------

    public function formLupa(): View
    {
        return view('auth.lupa');
    }

    public function kirimKode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identitas' => ['required', 'string', 'max:255'],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        $identitas = trim($data['identitas']);
        $kunci = 'lupa|'.Str::lower($identitas).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 3)) {
            return back()->withInput($request->only('identitas'))
                ->with('galat', 'Terlalu banyak permintaan kode. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');
        }
        RateLimiter::hit($kunci, 900);

        $user = User::cariByIdentitas($identitas);

        if ($user && $user->aktif) {
            $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($kode), 'created_at' => now()],
            );

            try {
                Mail::to($user->email)->send(new KodeSandi($kode, self::KODE_MENIT));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // Respons sama untuk akun yang ada maupun tidak, agar tidak bisa dipakai menebak akun.
        $request->session()->put('reset.identitas', $identitas);

        return redirect()->route('sandi.baru')->with('status', 'Kode verifikasi dikirim.');
    }

    public function formSandiBaru(Request $request): View|RedirectResponse
    {
        $identitas = old('identitas', $request->session()->get('reset.identitas'));

        if (! $identitas) {
            return redirect()->route('lupa');
        }

        $user = User::cariByIdentitas($identitas);

        return view('auth.sandi-baru', [
            'emailSamar' => $user ? $user->emailSamar() : '***@***',
            'identitas' => $identitas,
        ]);
    }

    public function simpanSandiBaru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identitas' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        $kunci = 'sandi-baru|'.Str::lower($data['identitas']).'|'.$request->ip();
        $user = User::cariByIdentitas($data['identitas']);
        $baris = $user ? DB::table('password_reset_tokens')->where('email', $user->email)->first() : null;

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            if ($baris) {
                DB::table('password_reset_tokens')->where('email', $baris->email)->delete();
            }

            return $this->gagalKode($request, 'Terlalu banyak percobaan. Minta kode baru.');
        }

        $valid = $user && $user->aktif && $baris
            && now()->subMinutes(self::KODE_MENIT)->lte($baris->created_at)
            && Hash::check($data['kode'], $baris->token);

        if (! $valid) {
            RateLimiter::hit($kunci, 900);

            return $this->gagalKode($request, 'Kode salah atau sudah kedaluwarsa.');
        }

        $user->password = $data['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        RateLimiter::clear($kunci);
        $request->session()->forget('reset.identitas');

        return redirect()->route('login')->with('status', 'Kata sandi diperbarui.');
    }

    private function gagalKode(Request $request, string $pesan): RedirectResponse
    {
        return back()->withInput($request->only('identitas'))->with('galat', $pesan);
    }
}
