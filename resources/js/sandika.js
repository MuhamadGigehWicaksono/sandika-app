const batasi = (nilai, minimum, maksimum) => Math.min(Math.max(nilai, minimum), maksimum);

// 1. Lihat atau sembunyikan kata sandi.
const lihatSandi = () => {
    document.querySelectorAll('[data-lihat-sandi]').forEach((tombol) => {
        const isian = document.getElementById(tombol.getAttribute('aria-controls'));

        if (!isian) {
            return;
        }

        tombol.addEventListener('click', () => {
            const terlihat = isian.type === 'password';

            isian.type = terlihat ? 'text' : 'password';
            tombol.setAttribute('aria-label', terlihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            tombol.setAttribute('aria-pressed', String(terlihat));
            tombol.querySelector('[data-mata="buka"]')?.classList.toggle('hidden', terlihat);
            tombol.querySelector('[data-mata="tutup"]')?.classList.toggle('hidden', !terlihat);
        });
    });
};

// 2. Label NIM/NIDN dan placeholder mengikuti peran.
const labelNomor = () => {
    document.querySelectorAll('[data-label-nomor]').forEach((isian) => {
        const formulir = isian.closest('form');

        if (!formulir) {
            return;
        }

        const label = isian.closest('div')?.querySelector('label');
        const email = formulir.querySelector('[data-email-mahasiswa]');

        const perbarui = () => {
            const dosen = formulir.querySelector('[name="peran"]:checked')?.value === 'dosen';
            const namaLabel = dosen ? 'NIDN' : 'NIM';

            if (label) {
                label.textContent = namaLabel;
            }

            isian.dataset.labelNomor = namaLabel;
            isian.placeholder = dosen ? '0612038401' : '30602300127';

            if (email) {
                email.placeholder = dosen ? email.dataset.emailDosen : email.dataset.emailMahasiswa;
            }
        };

        formulir.querySelectorAll('[name="peran"]').forEach((radio) => radio.addEventListener('change', perbarui));
        perbarui();
    });
};

// 3. Kekuatan kata sandi, empat tingkat.
const kekuatanSandi = () => {
    const wadah = document.getElementById('kekuatan-sandi');

    if (!wadah) {
        return;
    }

    const teks = ['Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];
    const warna = ['#C2416B', '#D98A1A', '#3F8F6B', '#0B6A6A'];
    const batang = wadah.querySelectorAll('[data-batang]');
    const keterangan = wadah.querySelector('[data-teks]');
    const sumber = wadah.closest('form')?.querySelector('[name="password"]');

    if (!sumber) {
        return;
    }

    const ukur = (sandi) => {
        if (!sandi.length) {
            return 0;
        }

        const variasi = [
            /[a-z]/.test(sandi) && /[A-Z]/.test(sandi),
            /\d/.test(sandi),
            /[^a-zA-Z0-9]/.test(sandi),
        ].filter(Boolean).length;

        return batasi(1 + Number(sandi.length >= 8) + variasi, 1, 4);
    };

    const perbarui = () => {
        const tingkat = ukur(sumber.value);

        if (keterangan) {
            keterangan.textContent = tingkat ? teks[tingkat - 1] : '';
            keterangan.style.color = tingkat ? warna[tingkat - 1] : '';
        }

        batang.forEach((elemen, urutan) => {
            elemen.style.backgroundColor = urutan < tingkat ? warna[tingkat - 1] : '';
            elemen.setAttribute('aria-hidden', String(urutan >= tingkat));
        });
    };

    sumber.addEventListener('input', perbarui);
    perbarui();
};

// 4. Penghitung huruf.
const hitungHuruf = () => {
    document.querySelectorAll('[data-hitung]').forEach((isian) => {
        const maks = Number(isian.dataset.maks || isian.getAttribute('maxlength') || 1000);
        const keluaran = isian.closest('div')?.querySelector('[data-hitung-teks]')
            ?? document.querySelector('[data-hitung-teks]');

        if (!keluaran) {
            return;
        }

        const perbarui = () => {
            keluaran.textContent = `${isian.value.length}/${maks}`;
        };

        isian.addEventListener('input', perbarui);
        perbarui();
    });
};

// 5. Kirim formulir otomatis saat pilihan berubah, misalnya status aspirasi.
const kirimOtomatis = () => {
    document.querySelectorAll('[data-kirim-otomatis]').forEach((kendali) => {
        kendali.addEventListener('change', () => {
            const formulir = kendali.closest('form');

            if (!formulir) {
                return;
            }

            if (typeof formulir.requestSubmit === 'function') {
                formulir.requestSubmit();
            } else {
                formulir.submit();
            }
        });
    });
};

// 6. Pesan berhasil hilang setelah 5 detik.
const pesanHilang = () => {
    document.querySelectorAll('.pesan-berhasil').forEach((pesan) => {
        window.setTimeout(() => {
            pesan.style.transition = 'opacity 300ms';
            pesan.style.opacity = '0';
            window.setTimeout(() => pesan.remove(), 320);
        }, 5000);
    });
};

// 7. Pratinjau foto dan kotak sensor pikselasi.
const sensorFoto = () => {
    const wadah = document.querySelector('[data-foto]');

    if (!wadah) {
        return;
    }

    const isian = wadah.querySelector('[data-foto-input]');
    const kanvas = wadah.querySelector('[data-foto-kanvas]');
    const galat = wadah.querySelector('[data-foto-galat]');
    const kotak = wadah.querySelector('[data-sensor-kotak]');
    const pegangan = wadah.querySelector('[data-sensor-ubah]');
    const saklar = wadah.querySelector('[data-sensor]');
    const kosong = wadah.querySelector('[data-foto-kosong]');
    const pratinjau = wadah.querySelector('[data-foto-pratinjau]');
    const hapus = wadah.querySelector('[data-hapus-foto]');
    const isianSensor = ['x', 'y', 'w', 'h'].map((kunci) => document.querySelector(`[name="sensor_${kunci}"]`));

    if (!isian || !kanvas || !kotak) {
        return;
    }

    const konteks = kanvas.getContext('2d');
    const asli = document.createElement('canvas');
    const asliKonteks = asli.getContext('2d');
    const kecil = document.createElement('canvas');
    const kecilKonteks = kecil.getContext('2d');

    let posisi = { x: 0, y: 0, w: 0, h: 0 };
    let adaFoto = false;

    const tampilGalat = (pesan) => {
        if (!galat) {
            return;
        }

        galat.textContent = pesan;
        galat.hidden = false;
    };

    const piksel = (x, y, w, h) => {
        if (w < 1 || h < 1) {
            return;
        }

        const blok = Math.max(4, Math.round(Math.min(w, h) / 14));
        const lebarKecil = Math.max(1, Math.round(w / blok));
        const tinggiKecil = Math.max(1, Math.round(h / blok));

        kecil.width = lebarKecil;
        kecil.height = tinggiKecil;
        kecilKonteks.imageSmoothingEnabled = true;
        kecilKonteks.drawImage(kanvas, x, y, w, h, 0, 0, lebarKecil, tinggiKecil);

        konteks.imageSmoothingEnabled = false;
        konteks.drawImage(kecil, 0, 0, lebarKecil, tinggiKecil, x, y, w, h);
        konteks.imageSmoothingEnabled = true;
    };

    const gambar = () => {
        if (!adaFoto) {
            return;
        }

        konteks.clearRect(0, 0, kanvas.width, kanvas.height);
        konteks.drawImage(asli, 0, 0);

        if (saklar?.checked) {
            piksel(posisi.x, posisi.y, posisi.w, posisi.h);
        }
    };

    const terapkan = () => {
        const aktif = Boolean(saklar?.checked) && adaFoto;

        kotak.hidden = !aktif;

        if (!adaFoto) {
            return;
        }

        kotak.style.left = `${(posisi.x / kanvas.width) * 100}%`;
        kotak.style.top = `${(posisi.y / kanvas.height) * 100}%`;
        kotak.style.width = `${(posisi.w / kanvas.width) * 100}%`;
        kotak.style.height = `${(posisi.h / kanvas.height) * 100}%`;
    };

    // Nilai sensor disimpan relatif 0-1 terhadap lebar dan tinggi foto.
    const simpanSensor = () => {
        const aktif = Boolean(saklar?.checked) && adaFoto;
        const nilai = aktif ? [
            (posisi.x / kanvas.width).toFixed(4),
            (posisi.y / kanvas.height).toFixed(4),
            (posisi.w / kanvas.width).toFixed(4),
            (posisi.h / kanvas.height).toFixed(4),
        ] : ['', '', '', ''];

        isianSensor.forEach((elemen, urutan) => {
            if (elemen) {
                elemen.value = nilai[urutan];
            }
        });
    };

    const keKanvas = (peristiwa) => {
        const kotakKanvas = kanvas.getBoundingClientRect();

        return {
            x: (peristiwa.clientX - kotakKanvas.left) * kanvas.width / kotakKanvas.width,
            y: (peristiwa.clientY - kotakKanvas.top) * kanvas.height / kotakKanvas.height,
        };
    };

    const seret = (peristiwa, mode) => {
        peristiwa.preventDefault();

        const awal = keKanvas(peristiwa);
        const mula = { ...posisi };
        const target = peristiwa.currentTarget;

        target.setPointerCapture?.(peristiwa.pointerId);

        const bergerak = (e) => {
            const titik = keKanvas(e);

            if (mode === 'ubah') {
                posisi.w = batasi(mula.w + titik.x - awal.x, 24, kanvas.width - mula.x);
                posisi.h = batasi(mula.h + titik.y - awal.y, 24, kanvas.height - mula.y);
            } else {
                posisi.x = batasi(mula.x + titik.x - awal.x, 0, kanvas.width - posisi.w);
                posisi.y = batasi(mula.y + titik.y - awal.y, 0, kanvas.height - posisi.h);
            }

            terapkan();
            gambar();
        };

        const lepas = () => {
            target.removeEventListener('pointermove', bergerak);
            target.removeEventListener('pointerup', lepas);
            target.removeEventListener('pointercancel', lepas);
            simpanSensor();
        };

        target.addEventListener('pointermove', bergerak);
        target.addEventListener('pointerup', lepas);
        target.addEventListener('pointercancel', lepas);
    };

    kotak.addEventListener('pointerdown', (peristiwa) => seret(peristiwa, 'geser'));
    pegangan?.addEventListener('pointerdown', (peristiwa) => {
        peristiwa.stopPropagation();
        seret(peristiwa, 'ubah');
    });

    // Tombol panah memindahkan kotak, Shift + panah mengubah ukuran dari sudut kanan bawah.
    const arahPanah = {
        ArrowLeft: [-8, 0],
        ArrowRight: [8, 0],
        ArrowUp: [0, -8],
        ArrowDown: [0, 8],
    };

    kotak.addEventListener('keydown', (peristiwa) => {
        const geser = arahPanah[peristiwa.key];

        if (!geser) {
            return;
        }

        peristiwa.preventDefault();

        const [dx, dy] = geser;

        if (peristiwa.shiftKey) {
            posisi.w = batasi(posisi.w + dx, 24, kanvas.width - posisi.x);
            posisi.h = batasi(posisi.h + dy, 24, kanvas.height - posisi.y);
        } else {
            posisi.x = batasi(posisi.x + dx, 0, kanvas.width - posisi.w);
            posisi.y = batasi(posisi.y + dy, 0, kanvas.height - posisi.h);
        }

        terapkan();
        gambar();
        simpanSensor();
    });

    saklar?.addEventListener('change', () => {
        terapkan();
        gambar();
        simpanSensor();
    });

    isian.addEventListener('change', () => {
        const berkas = isian.files?.[0];

        if (!berkas) {
            return;
        }

        if (galat) {
            galat.textContent = '';
            galat.hidden = true;
        }

        if (!['image/jpeg', 'image/png'].includes(berkas.type)) {
            tampilGalat('Foto harus JPG atau PNG.');
            isian.value = '';

            return;
        }

        if (berkas.size > 8 * 1024 * 1024) {
            tampilGalat('Ukuran foto maksimal 8 MB.');
            isian.value = '';

            return;
        }

        const alamat = URL.createObjectURL(berkas);
        const foto = new Image();

        foto.onload = () => {
            URL.revokeObjectURL(alamat);

            const skala = Math.min(1, 1600 / Math.max(foto.naturalWidth, foto.naturalHeight));

            kanvas.width = Math.max(1, Math.round(foto.naturalWidth * skala));
            kanvas.height = Math.max(1, Math.round(foto.naturalHeight * skala));
            asli.width = kanvas.width;
            asli.height = kanvas.height;
            asliKonteks.clearRect(0, 0, asli.width, asli.height);
            asliKonteks.drawImage(foto, 0, 0, asli.width, asli.height);

            adaFoto = true;
            posisi = {
                x: Math.round(kanvas.width * 0.34),
                y: Math.round(kanvas.height * 0.28),
                w: Math.round(kanvas.width * 0.32),
                h: Math.round(kanvas.height * 0.34),
            };

            if (saklar) {
                saklar.checked = true;
            }

            kosong?.setAttribute('hidden', '');
            pratinjau?.removeAttribute('hidden');
            terapkan();
            gambar();
            simpanSensor();
        };

        foto.onerror = () => {
            URL.revokeObjectURL(alamat);
            tampilGalat('Foto harus JPG atau PNG.');
        };

        foto.src = alamat;
    });

    hapus?.addEventListener('click', () => {
        adaFoto = false;
        isian.value = '';
        konteks.clearRect(0, 0, kanvas.width, kanvas.height);

        if (saklar) {
            saklar.checked = false;
        }

        kotak.hidden = true;
        kosong?.removeAttribute('hidden');
        pratinjau?.setAttribute('hidden', '');
        simpanSensor();
    });

    wadah.closest('form')?.addEventListener('submit', simpanSensor);
    terapkan();
};

// Geser hanya pita menu agar posisi baca halaman tetap terjaga.
const menuAdmin = () => {
    const menu = document.querySelector('[data-menu-admin]');
    const aktif = menu?.querySelector('[aria-current="page"]');

    if (!aktif) {
        return;
    }

    const tampilkanAktif = () => {
        if (menu.scrollWidth > menu.clientWidth) {
            const batas = menu.getBoundingClientRect();
            const item = aktif.getBoundingClientRect();
            menu.scrollLeft += item.left - batas.left - (menu.clientWidth - item.width) / 2;
        }
    };

    new ResizeObserver(tampilkanAktif).observe(menu);
    document.fonts.ready.then(tampilkanAktif);
};

document.addEventListener('DOMContentLoaded', () => {
    menuAdmin();
    lihatSandi();
    labelNomor();
    kekuatanSandi();
    hitungHuruf();
    kirimOtomatis();
    pesanHilang();
    sensorFoto();
});
