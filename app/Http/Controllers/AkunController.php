<?php

namespace App\Http\Controllers;

use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function index(): View
    {
        return view('akun.index');
    }

    public function gantiAlias(Request $request): RedirectResponse
    {
        // Pemilik aspirasi lama tetap terhubung lewat penanda pemilik, bukan alias.
        $request->user()->increment('alias_versi');

        return back()->with('status', 'Nama samaran diganti.');
    }

    public function gantiSandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sandi_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:sandi_lama', Password::min(8)],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Kata sandi diperbarui.');
    }
}
