# Katalog dan detail ruangan

## Cara menjalankan

Setelah mengambil cabang pengembangan, gunakan database lokal yang sudah dikonfigurasi.

```sh
php artisan migrate
php artisan dataset:import --only=ruangan
php artisan serve
```

Buka `http://127.0.0.1:8000/ruangan`. Katalog memakai tabel `rooms`, bukan daftar Ruang A–E. Filter bisa digabung dan hasil ditampilkan 12 per halaman. Status boleh dipinjam tidak berarti ruang kosong pada suatu tanggal atau jam.

## Foto ruangan

Foto asli belum disertakan karena belum ada dokumentasi per ruang. Foto gedung yang sudah ada ditampilkan dengan keterangan yang membedakannya dari foto ruangan.

Cara menambahkan beberapa foto tanpa mengubah kode:

1. Buat folder dengan slug ruangan di `public/assets/rooms/`, misalnya `public/assets/rooms/r-vok-101/`.
2. Simpan foto yang diizinkan kampus sebagai `01.jpg`, `02.jpg`, atau `03.webp`. Gunakan format JPG, PNG, atau WebP dan nama file tanpa spasi.
3. Refresh katalog dan detail ruangan. Foto dengan urutan pertama menjadi cover; semua foto tampil di galeri.

Alternatif: isi kolom database `foto_ruangan` atau kolom dataset yang sesuai dengan lokasi relatif di disk public, misalnya `ruangan/r-vok-101.jpg`. Simpan file di `storage/app/public/ruangan/` dan jalankan `php artisan storage:link` jika tautan penyimpanan belum tersedia. Foto ini menjadi cover utama. Jangan masukkan URL eksternal atau data pribadi dalam foto.

## Batas pekerjaan

Data kapasitas, fasilitas dan sebagian status masih memerlukan konfirmasi pengelola. Halaman detail tidak menganggap ruang kosong hanya karena statusnya boleh dipinjam. Ruang yang dibatasi atau tidak aktif tidak mempunyai tombol pinjam.

Pemilihan dari detail membawa ruangan ke formulir yang ada. Pemeriksaan jadwal untuk ruang dataset berhenti dengan penjelasan jadwal belum tercatat, bukan menyatakan tidak bentrok. Kalender beranda, rekomendasi Best-Fit, transaksi dan pengelolaan jadwal kampus tetap menjadi tahap berikutnya. Tautan Ruang A–E dari beranda lama tetap bekerja.
