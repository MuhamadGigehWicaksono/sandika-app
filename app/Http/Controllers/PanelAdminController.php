<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Kripto;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class PanelAdminController extends Controller
{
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
            'perluDitinjau' => $this->daftarAspirasi()->where('a.moderation_status', 'ditandai')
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
            'antrean' => $this->daftarAspirasi()->where('a.moderation_status', 'ditandai')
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

    private function barisAspirasi(object $baris): array
    {
        return [
            'id' => $baris->id,
            'uuid' => bin2hex($baris->uuid),
            'alias' => $baris->alias,
            'kategori' => $baris->kategori,
            'waktu' => Carbon::parse($baris->created_at)->diffForHumans(),
            'status' => $baris->status,
            'alasan' => $baris->moderation_reason,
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
