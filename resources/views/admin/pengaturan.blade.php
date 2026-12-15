@extends('layouts.admin')

@section('judul', 'Pengaturan')

@section('isi')
    <x-pesan />

    <div class="space-y-5">
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-kata">
            <h2 id="judul-kata" class="mb-4 font-judul text-xl font-semibold text-tinta">Kata terlarang</h2>

            @if (Route::has('admin.kata.simpan'))
                <form action="{{ route('admin.kata.simpan') }}" method="post" class="mb-4 flex flex-col gap-3 sm:flex-row">
                    @csrf
                    <div class="flex-1">
                        <label for="kata" class="sr-only">Kata baru</label>
                        <input id="kata" name="kata" type="text" placeholder="Kata baru" class="isian w-full" required>
                    </div>
                    <div>
                        <label for="tindakan" class="sr-only">Tindakan</label>
                        <select id="tindakan" name="tindakan" class="isian w-full sm:w-40">
                            <option value="tahan">Tahan</option>
                            <option value="sensor">Sensor</option>
                        </select>
                    </div>
                    <button type="submit" class="tombol tombol-utama sm:w-32">Tambah</button>
                </form>
            @endif

            <ul>
                @forelse ($kataTerlarang as $baris)
                    <li class="flex items-center justify-between gap-3 border-t border-[#ECE5F6] py-3 first:border-0">
                        <span class="font-mono text-[13px] wrap-anywhere text-tinta">{{ data_get($baris, 'kata') }}</span>
                        <div class="flex items-center gap-3">
                            @if (data_get($baris, 'tindakan') === 'tahan')
                                <span class="lencana lencana-proses">Tahan</span>
                            @else
                                <span class="lencana bg-ungu-muda text-redup">Sensor</span>
                            @endif
                            @if (Route::has('admin.kata.hapus'))
                                <form action="{{ route('admin.kata.hapus', data_get($baris, 'id')) }}" method="post">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center text-sm font-bold text-merah">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-redup">Belum ada kata terlarang.</li>
                @endforelse
            </ul>
        </section>

        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-keamanan">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 id="judul-keamanan" class="font-judul text-xl font-semibold text-tinta">Keamanan</h2>
                @if (data_get($keamanan, 'utuh') === null)
                    <span class="lencana lencana-netral">Belum diperiksa</span>
                @elseif (data_get($keamanan, 'utuh'))
                    <span class="lencana lencana-selesai">Semua utuh</span>
                @else
                    <span class="lencana bg-merah-muda text-merah">Ada data rusak</span>
                @endif
            </div>

            <dl class="space-y-3 text-[15px]">
                <div class="flex flex-wrap gap-2">
                    <dt class="w-44 shrink-0 text-redup">Enkripsi</dt>
                    <dd class="font-mono text-[13px] font-bold text-tinta">{{ data_get($keamanan, 'enkripsi') }}</dd>
                </div>
                <div class="flex flex-wrap gap-2">
                    <dt class="w-44 shrink-0 text-redup">Integritas</dt>
                    <dd class="font-mono text-[13px] font-bold text-tinta">{{ data_get($keamanan, 'integritas') }}</dd>
                </div>
                <div class="flex flex-wrap gap-2">
                    <dt class="w-44 shrink-0 text-redup">Kunci per pesan</dt>
                    <dd class="font-bold text-tinta">{{ data_get($keamanan, 'kunci') }}</dd>
                </div>
                <div class="flex flex-wrap gap-2">
                    <dt class="w-44 shrink-0 text-redup">Pemeriksaan terakhir</dt>
                    <dd class="font-bold text-tinta">{{ data_get($keamanan, 'pemeriksaan_terakhir') }}</dd>
                </div>
                <div class="flex flex-wrap gap-2">
                    <dt class="w-44 shrink-0 text-redup">Data tersimpan</dt>
                    <dd class="font-bold text-tinta">{{ data_get($keamanan, 'data_tersimpan') }}</dd>
                </div>
            </dl>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @if (Route::has('admin.integritas'))
                    <form action="{{ route('admin.integritas') }}" method="post">
                        @csrf
                        <button type="submit" class="tombol tombol-gelap mt-5 w-full">Periksa integritas</button>
                    </form>
                @endif
                @if (Route::has('admin.data-contoh'))
                    <form action="{{ route('admin.data-contoh') }}" method="post">
                        @csrf
                        <button type="submit" class="tombol tombol-garis mt-5 w-full">Kembalikan data contoh</button>
                    </form>
                @endif
            </div>
        </section>
    </div>
@endsection
