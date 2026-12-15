<?php

namespace App\Http\Controllers;

use App\Services\AspirasiGagal;
use App\Services\AspirasiService;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AspirasiController extends Controller
{
    public function tulis(Request $request): View
    {
        $this->hanyaPengguna($request);

        return view('tulis.index', [
            'kategori' => DB::table('categories')->orderBy('id')->get(['slug', 'name as nama']),
        ]);
    }

    public function simpan(Request $request, AspirasiService $layanan): RedirectResponse
    {
        $this->hanyaPengguna($request);

        $data = $request->validate([
            'kategori' => ['required', 'string', 'exists:categories,slug'],
            'isi' => ['required', 'string', 'max:1000'],
            'foto' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png', 'max:8192'],
            'sensor' => ['nullable', 'boolean'],
            'sensor_x' => ['nullable', 'numeric', 'between:0,1'],
            'sensor_y' => ['nullable', 'numeric', 'between:0,1'],
            'sensor_w' => ['nullable', 'numeric', 'between:0,1'],
            'sensor_h' => ['nullable', 'numeric', 'between:0,1'],
            'sekali_lihat' => ['nullable', 'boolean'],
        ], PesanValidasi::PESAN + [
            'foto.mimetypes' => 'Foto harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 8 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 8 MB.',
        ], PesanValidasi::NAMA);

        $sensor = null;

        if ($request->hasFile('foto') && $request->boolean('sensor')
            && collect(['x', 'y', 'w', 'h'])->every(fn ($k) => is_numeric($data['sensor_'.$k] ?? null))) {
            $sensor = [
                'x' => (float) $data['sensor_x'],
                'y' => (float) $data['sensor_y'],
                'w' => (float) $data['sensor_w'],
                'h' => (float) $data['sensor_h'],
            ];
        }

        try {
            $hasil = $layanan->kirim(
                $request->user(),
                $data['kategori'],
                $data['isi'],
                $request->file('foto'),
                $sensor,
                $request->boolean('sekali_lihat'),
            );
        } catch (AspirasiGagal $e) {
            if ($e->kolom === '') {
                return back()->withInput()->with('galat', $e->getMessage());
            }

            throw ValidationException::withMessages([$e->kolom => $e->getMessage()]);
        }

        return redirect()->route('beranda')->with('status', $hasil['ditandai']
            ? 'Aspirasi terkirim. Admin akan meninjaunya sebelum tampil.'
            : 'Aspirasi terkirim.');
    }

    /** Admin hanya memantau; menulis aspirasi khusus mahasiswa dan dosen (docs/PLAN.md 4.8). */
    private function hanyaPengguna(Request $request): void
    {
        abort_if($request->user()->adalahAdmin(), 403);
    }
}
