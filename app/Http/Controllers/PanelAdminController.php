<?php

namespace App\Http\Controllers;

use App\Mail\KodeSandi;
use App\Models\User;
use App\Services\AdminKeamananService;
use App\Services\Kripto;
use App\Support\PesanValidasi;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PanelAdminController extends Controller
{
    private const TRANSISI_STATUS = [
        'diterima' => ['diterima', 'diproses'],
        'diproses' => ['diterima', 'diproses', 'selesai'],
        'selesai' => ['diproses', 'selesai'],
    ];

    public function ringkasan(): View
    {
        $jumlah = DB::table('aspirations')->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')->pluck('jumlah', 'status');

        return view('admin.ringkasan', [
            'statistik' => [
                'masuk_hari_ini' => DB::table('aspirations')->whereDate('created_at', today())->count(),
                'belum_ditangani' => $jumlah->get('diterima', 0),
                'diproses' => $jumlah->get('diproses', 0),
                'selesai' => $jumlah->get('selesai', 0),
            ],
            'perKategori' => DB::table('categories as c')
                ->leftJoin('aspirations as a', 'a.category_id', '=', 'c.id')
                ->selectRaw('c.name as nama, count(a.id) as jumlah')
                ->groupBy('c.id', 'c.name')->orderBy('c.id')->get(),
            'perluDitinjau' => $this->antreanModerasi()
                ->limit(3)->get()->map($this->barisAspirasi(...)),
        ]);
    }

    public function aspirasi(Request $request): View
    {
        $status = $request->query('status');
        if (! in_array($status, ['diterima', 'diproses', 'selesai'], true)) {
            $status = null;
        }

        $cari = $this->pencarian($request);
        $daftar = $this->daftarAspirasi();
        if ($cari !== '') {
            $daftar->where(function (Builder $query) use ($cari) {
                $query->whereLike('a.alias', "%{$cari}%")->orWhereLike('c.name', "%{$cari}%");
            });
        }

        $hitung = (clone $daftar)->reorder()->select('a.status')->selectRaw('count(*) as jumlah')
            ->groupBy('a.status')->pluck('jumlah', 'status');
        $hitung['semua'] = $hitung->sum();

        $aspirasi = $daftar->when($status, fn ($q) => $q->where('a.status', $status))
            ->simplePaginate(20)->withQueryString()->through($this->barisAspirasi(...));

        return view('admin.aspirasi', compact('aspirasi', 'hitung', 'status', 'cari'));
    }

    public function moderasi(): View
    {
        return view('admin.moderasi', [
            'antrean' => $this->antreanModerasi()
                ->simplePaginate(20)->through($this->barisAspirasi(...)),
        ]);
    }

    public function pengguna(Request $request): View
    {
        $peran = $request->query('peran');
        if (! in_array($peran, ['mahasiswa', 'dosen'], true)) {
            $peran = null;
        }

        $cari = $this->pencarian($request);
        $daftar = DB::table('users')->whereIn('peran', ['mahasiswa', 'dosen'])
            ->when($cari !== '', fn ($q) => $q->whereLike('nomor_induk', "%{$cari}%"));
        $hitung = (clone $daftar)->selectRaw('peran, count(*) as jumlah')
            ->groupBy('peran')->pluck('jumlah', 'peran');
        $hitung['semua'] = $hitung->sum();

        // Hitung kiriman dari rekap per jam tanpa mengaitkan pengguna dengan isi aspirasi.
        $daftarPengguna = $daftar->when($peran, fn ($q) => $q->where('peran', $peran))
            ->select('id', 'nomor_induk', 'peran', 'aktif')
            ->selectSub(DB::table('submission_log')->whereColumn('user_id', 'users.id')
                ->selectRaw('coalesce(sum(count), 0)'), 'jumlah_aspirasi')
            ->orderBy('id')->simplePaginate(20)->withQueryString()
            ->through(function ($user) {
                $user->nomor_induk = User::samarkanNomor($user->nomor_induk);

                return $user;
            });

        return view('admin.pengguna', compact('daftarPengguna', 'hitung', 'peran', 'cari'));
    }

    public function pengaturan(): View
    {
        $cek = DB::table('integrity_checks')->latest('checked_at')->latest('id')->first();

        return view('admin.pengaturan', [
            'kataTerlarang' => DB::table('forbidden_words')->orderBy('word')
                ->get(['id', 'word as kata', 'action as tindakan']),
            'keamanan' => [
                'enkripsi' => 'Camellia-256-CTR',
                'integritas' => 'HMAC-SHA256',
                'kunci' => 'Dibungkus kunci induk',
                'pemeriksaan_terakhir' => $cek ? Carbon::parse($cek->checked_at)->translatedFormat('j F Y, H.i') : 'Belum diperiksa',
                'data_tersimpan' => DB::table('aspirations')->count().' aspirasi · '.DB::table('aspiration_images')->count().' foto',
                'utuh' => $cek ? (bool) $cek->is_intact : null,
            ],
        ]);
    }

    public function ubahStatus(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        abort_unless(ctype_xdigit($uuid) && strlen($uuid) === 32, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['diterima', 'diproses', 'selesai'])],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        $aspirasi = DB::table('aspirations')->where('uuid', hex2bin($uuid))->first(['id', 'status']);
        abort_unless($aspirasi, 404);

        $diizinkan = self::TRANSISI_STATUS[$aspirasi->status] ?? [];

        if (! in_array($data['status'], $diizinkan, true)) {
            abort(409, 'Perubahan status tidak sesuai urutan.');
        }

        if ($data['status'] !== $aspirasi->status) {
            DB::table('aspirations')->where('id', $aspirasi->id)->update(['status' => $data['status']]);
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => $data['status']]);
        }

        return back()->with('status', 'Status aspirasi diperbarui.');
    }

    public function loloskan(int $id): RedirectResponse
    {
        abort_unless(DB::table('aspirations')->where('id', $id)->exists(), 404);

        DB::transaction(function () use ($id) {
            DB::table('aspirations')->where('id', $id)->update([
                'moderation_status' => 'lolos',
                'moderation_reason' => null,
            ]);
            DB::table('reports')->where('aspiration_id', $id)->delete();
        });

        return back()->with('status', 'Aspirasi diloloskan.');
    }

    public function hapusModerasi(int $id): RedirectResponse
    {
        abort_unless(DB::table('aspirations')->where('id', $id)->exists(), 404);

        $pathFoto = DB::table('aspiration_images')->where('aspiration_id', $id)->value('path');

        DB::transaction(function () use ($id) {
            DB::table('aspirations')->where('id', $id)->delete();
        });

        if ($pathFoto) {
            Storage::disk('local')->delete($pathFoto);
        }

        return back()->with('status', 'Aspirasi dihapus.');
    }

    public function resetSandi(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_if($user->adalahAdmin(), 403);

        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($kode), 'created_at' => now()],
        );

        try {
            Mail::to($user->email)->send(new KodeSandi($kode, 15));
        } catch (Throwable $e) {
            report($e);
        }

        Log::info('Kode reset kata sandi untuk pengguna #'.$user->id.': '.$kode);

        return back()->with('status', 'Kode reset kata sandi dikirim ke email pengguna.');
    }

    public function ubahAktif(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_if($user->adalahAdmin(), 403);

        $user->update(['aktif' => ! $user->aktif]);

        return back()->with('status', 'Status pengguna diubah.');
    }

    public function simpanKata(Request $request): RedirectResponse
    {
        $request->merge([
            'kata' => mb_strtolower(trim((string) $request->input('kata'))),
        ]);

        $data = $request->validate([
            'kata' => ['required', 'string', 'max:100', 'unique:forbidden_words,word'],
            'tindakan' => ['required', Rule::in(['tahan', 'sensor'])],
        ], PesanValidasi::PESAN, PesanValidasi::NAMA);

        DB::table('forbidden_words')->insert([
            'word' => $data['kata'],
            'action' => $data['tindakan'],
        ]);

        return back()->with('status', 'Kata ditambahkan.');
    }

    public function hapusKata(int $id): RedirectResponse
    {
        $terhapus = DB::table('forbidden_words')->where('id', $id)->delete();
        abort_unless($terhapus > 0, 404);

        return back()->with('status', 'Kata dihapus.');
    }

    public function periksaIntegritas(AdminKeamananService $layanan): RedirectResponse
    {
        $hasil = $layanan->periksaIntegritas();

        return $hasil['utuh']
            ? back()->with('status', 'Pemeriksaan selesai. Semua utuh.')
            : back()->with('galat', 'Pemeriksaan selesai. Ditemukan data rusak atau diubah.');
    }

    public function kembalikanDataContoh(AdminKeamananService $layanan): RedirectResponse
    {
        $layanan->kembalikanDataContoh();

        return back()->with('status', 'Data contoh dikembalikan.');
    }

    private function pencarian(Request $request): string
    {
        $cari = $request->query('cari');

        return is_string($cari) ? trim($cari) : '';
    }

    private function daftarAspirasi(): Builder
    {
        return DB::table('aspirations as a')
            ->join('categories as c', 'c.id', '=', 'a.category_id')
            ->leftJoin('message_keys as k', function ($join) {
                $join->on('k.aspiration_id', '=', 'a.id')->where('a.is_view_once', false);
            })
            ->select('a.id', 'a.uuid', 'a.alias', 'c.name as kategori', 'a.status', 'a.created_at',
                'a.moderation_reason', 'a.is_view_once', 'a.iv', 'a.mac', 'a.ciphertext',
                'k.wrapped_key', 'k.iv_wrap', 'k.mac_wrap')
            ->latest('a.created_at')->latest('a.id');
    }

    private function antreanModerasi(): Builder
    {
        return $this->daftarAspirasi()
            ->addSelect([
                'jumlah_laporan' => DB::table('reports')
                    ->whereColumn('aspiration_id', 'a.id')
                    ->selectRaw('count(*)'),
                'alasan_laporan' => DB::table('reports')
                    ->whereColumn('aspiration_id', 'a.id')
                    ->latest('id')
                    ->limit(1)
                    ->select('reason'),
            ])
            ->where(function (Builder $query) {
                $query->where('a.moderation_status', 'ditandai')
                    ->orWhereExists(fn (Builder $sub) => $sub->selectRaw('1')->from('reports')->whereColumn('reports.aspiration_id', 'a.id'));
            });
    }

    private function barisAspirasi(object $baris): array
    {
        $alasan = $baris->moderation_reason;
        $jumlahLaporan = (int) ($baris->jumlah_laporan ?? 0);

        if ($alasan === null && $jumlahLaporan > 0) {
            $alasan = ($baris->alasan_laporan ?: 'Dilaporkan pengguna').' ('.$jumlahLaporan.')';
        }

        return [
            'id' => $baris->id,
            'uuid' => bin2hex($baris->uuid),
            'alias' => $baris->alias,
            'kategori' => $baris->kategori,
            'waktu' => Carbon::parse($baris->created_at)->diffForHumans(),
            'status' => $baris->status,
            'alasan' => $alasan,
            'sekali_lihat' => (bool) $baris->is_view_once,
            'isi' => $baris->is_view_once ? null : $this->bacaIsi($baris),
        ];
    }

    private function bacaIsi(object $baris): string
    {
        if ($baris->wrapped_key === null || $baris->ciphertext === null || $baris->iv === null || $baris->mac === null) {
            return 'Isi tidak tersedia.';
        }

        $kripto = app(Kripto::class);

        try {
            $kunci = $kripto->bukaBungkus((array) $baris, $baris->uuid);

            return $kripto->dekripsi($kunci, $baris->uuid, Kripto::TEKS, (array) $baris);
        } catch (RuntimeException) {
            return 'Isi tidak tersedia.';
        }
    }
}
