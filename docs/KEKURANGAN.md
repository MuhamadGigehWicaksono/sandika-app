## Pengguna biasa

Buka pesan sekali lihat (aspirasi.buka): dekripsi, kirim isinya lewat flash sekali_lihat, lalu hapus ciphertext, IV, MAC, kunci, dan file fotonya secara permanen. Rute ini masih placeholder.
Penyaji foto: feed butuh foto_url, jadi perlu rute yang mendekripsi .bin menjadi PNG dengan Cache-Control: no-store. Rute ini harus mengembalikan 404 untuk pesan sekali lihat.
Laporkan aspirasi (/report): ada di desain API, tapi belum ada tombol atau tabelnya.

## Admin

Ubah status aspirasi (diterima, diproses, selesai), dengan 409 bila urutannya tidak sesuai.
Antrean moderasi: loloskan atau hapus pesan yang ditandai, plus badge $jumlahModerasi.
Kelola kata terlarang (tambah dan hapus).
Pengguna: reset kata sandi dan aktif/nonaktif.
Pengaturan keamanan: tombol "Periksa integritas" (verifikasi MAC semua data, tabel integrity_checks sudah ada), "data contoh", dan data $keamanan untuk halaman pengaturan.
Ringkasan admin: statistik dan data per kategori.

Sebagian rute admin kemungkinan masih berupa placeholder di sementara.php. Saya belum memeriksanya satu per satu, jadi perlu dicek.

Pelengkap

Lab Camellia (/api/lab/teks dan /api/lab/citra): perlu metrik di Citra.php (histogram, entropi, korelasi, PSNR, NPCR/UACI). Ini inti nilai untuk mata kuliah Kripto dan PCD.
Uji performa dan keamanan: tes MySQL sungguhan, pengujian batas unggah foto 8 MB di server, dan pengecekan bahwa tidak ada plaintext yang masuk log.