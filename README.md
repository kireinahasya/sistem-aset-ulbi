# Sistem Aset Kampus ULBI

**Sistem Alokasi dan Peminjaman Aset Kampus Berbasis Web Menggunakan Best-Fit dan Interval Conflict Detection (Studi Kasus: ULBI)**

Proyek TI II ini mengembangkan aplikasi untuk membantu peminjam mencari ruangan dan sarana kampus sesuai kebutuhan, mengajukan peminjaman, dan memantau statusnya. Admin Logistik mengelola aset, meninjau pengajuan, serta mencatat pengembalian dan kondisi aset.

## Status pengembangan

Tahap saat ini adalah prototipe antarmuka menggunakan Blade, Bootstrap 5, layout bersama, dan data contoh. Data ruangan, fasilitas, jadwal, dan stok digunakan untuk mendemonstrasikan alur aplikasi.

| Cabang | Isi |
| --- | --- |
| `main` | Proyek awal Laravel dan README proyek. |
| `fitur/beranda-aset` | Prototipe beranda, kalender, pencarian rekomendasi, katalog dan detail ruangan, serta dokumentasi alur dan use case. |

Gunakan cabang `fitur/beranda-aset` untuk mencoba prototipe. Perkembangan antarmuka tersedia pada draft pull request berikut.

[Prototipe dan perubahan pengembangan](https://github.com/kireinahasya/sistem-aset-ulbi/pull/1)

## Peran pengguna

| Peran | Tanggung jawab yang direncanakan |
| --- | --- |
| Peminjam | Mahasiswa, dosen, atau staf yang melihat ketersediaan aset, mengajukan peminjaman, dan memantau status serta riwayat sendiri. |
| Admin Logistik | Petugas yang mengelola data aset, memberikan keputusan pengajuan, mencatat penyerahan dan pengembalian, serta melihat laporan. |

Mahasiswa, dosen, dan staf menggunakan fitur peminjaman yang sama dalam rancangan awal. Pembagian tugas petugas dan aturan persetujuan akan disesuaikan dengan prosedur Logistik ULBI.

## Aset yang dikelola

- **Ruangan** dengan data kapasitas, fasilitas bawaan, kondisi, dan status.
- **Fasilitas bawaan ruangan**, misalnya AC dan proyektor terpasang.
- **Sarana tambahan** dengan stok dan kondisi, misalnya mikrofon, set tiang dan tatakan bendera, sofa dosen, dan meja tamu.

Peminjam dapat mengajukan ruangan dan/atau sarana tambahan sesuai waktu serta jumlah unit yang diperlukan.

## Fitur dan kemajuan

| Bagian | Fitur | Status |
| --- | --- | --- |
| Beranda | Informasi aplikasi dan akses pencarian ruang | Tersedia dengan data contoh |
| Kalender | Pilih tanggal dan lihat slot kosong ruangan | Tersedia dengan data contoh |
| Rekomendasi | Cari berdasarkan waktu, kapasitas, dan fasilitas, lalu urutkan dengan Best-Fit | Tersedia dengan data contoh |
| Katalog ruangan | Filter gedung, lantai, pengelola, kapasitas, fasilitas dan status; detail dan galeri foto | Membaca dataset ruangan di database; detail menampilkan jam kosong dari jadwal yang diimpor |
| Contoh keadaan khusus | Jadwal bentrok, stok kurang, validasi pencarian, dan hasil pencarian kosong | Tersedia dengan data contoh |
| Akun | Registrasi Peminjam, login mahasiswa, dan pemulihan kata sandi | Login dan registrasi mahasiswa memakai data NPM dataset; tautan atur ulang kata sandi dikirim melalui email; akun admin direncanakan. |
| Katalog sarana | Filter kategori, status stok, dan jumlah minimum; detail stok, kondisi, isi set, serta foto referensi atau inventaris; pilih sarana untuk formulir peminjaman | Membaca dataset logistik di database; ketersediaan pada tanggal tertentu diperiksa saat pengajuan dikirim |
| Pengajuan | Formulir penanggung jawab, kegiatan, waktu, ruangan, sarana, dan lampiran PDF opsional | Tersimpan di database dengan status awal **Menunggu persetujuan** setelah masuk; tamu dapat mengisi lalu diarahkan ke halaman masuk. |
| Status dan riwayat | Daftar dan detail pengajuan sendiri, unduh surat permohonan dan surat Sarpras | Daftar dan detail pengajuan yang sudah dikirim tersedia; keputusan admin, alasan penolakan, dan notifikasi direncanakan. |
| Notifikasi website | Pemberitahuan keputusan pengajuan dan tautan ke detailnya | Direncanakan |
| Admin | Dasbor, kelola aset, persetujuan, penyerahan, dan pengembalian beserta kondisi | Direncanakan |
| Laporan | Lihat dan ekspor laporan PDF/Excel | Direncanakan |

Pengiriman pemberitahuan melalui email dapat dikembangkan setelah alur notifikasi website selesai. Ketentuan wajib lampiran surat permohonan atau izin kegiatan perlu dikonfirmasi kepada Logistik ULBI.

## Alur peminjaman yang dituju

1. Peminjam membuka katalog atau kalender dan mencari aset sesuai kebutuhan.
2. Peminjam masuk ke akun, lalu melengkapi kegiatan, waktu penggunaan, pilihan aset, jumlah sarana, dan lampiran sesuai ketentuan.
3. Sistem memeriksa isian, kapasitas, konflik waktu, dan stok sarana selama rentang peminjaman.
4. Pengajuan valid berstatus **Menunggu persetujuan**.
5. Admin meninjau pengajuan dan memeriksa kembali ketersediaan sebelum memberikan keputusan.
6. Pengajuan yang **Disetujui** memperoleh alokasi aset. Pengajuan yang **Ditolak** menampilkan alasan dan dapat diajukan kembali melalui formulir baru.
7. Admin mencatat penyerahan aset sehingga peminjaman berstatus **Sedang dipinjam**.
8. Setelah penggunaan, admin memeriksa jumlah dan kondisi pengembalian. Peminjaman yang telah diselesaikan berstatus **Selesai** dan tersimpan di riwayat.

Langkah 1–4 sudah tersedia untuk mahasiswa. Langkah 5–8 (keputusan admin, penyerahan, dan pengembalian) masih direncanakan.

## Metode

**Best-Fit** mengurutkan ruangan yang tersedia dan memenuhi kebutuhan berdasarkan sisa kapasitas paling sedikit. Contohnya, untuk 35 peserta, ruang berkapasitas 40 orang lebih dahulu direkomendasikan daripada ruang berkapasitas 80 orang jika keduanya memenuhi fasilitas dan waktu yang diminta.

**Interval Conflict Detection** memeriksa tumpang tindih waktu. Dua jadwal bertabrakan jika waktu mulai pengajuan lebih awal daripada waktu selesai peminjaman lain, dan waktu selesai pengajuan melewati waktu mulai peminjaman tersebut. Jadwal berurutan yang berakhir dan dimulai pada jam yang sama dapat digunakan bergantian.

Untuk sarana, pemeriksaan juga memperhitungkan jumlah unit yang sedang dialokasikan pada rentang waktu penggunaan dan kondisi aset yang layak dipinjam.

## Teknologi

| Komponen | Penggunaan |
| --- | --- |
| Laravel 13 dan PHP | Kerangka aplikasi |
| Blade dan Bootstrap 5 | Antarmuka dan layout bersama |
| SQLite | Konfigurasi lokal prototipe saat ini |
| MySQL | Basis data yang dituju untuk implementasi transaksi |
| Git dan GitHub | Pengelolaan versi kode dan dokumentasi |

Bootstrap, font, logo, dan foto kampus sudah disertakan di cabang prototipe. Halaman demo dapat dijalankan tanpa npm.

## Menjalankan prototipe

Siapkan Git, Composer, serta PHP 8.4 (minimal 8.4.1) atau 8.5 dengan ekstensi yang memenuhi `composer.lock`, termasuk PDO SQLite.

Untuk pemasangan pertama pada folder baru, jalankan perintah berikut.

```sh
git clone --branch fitur/beranda-aset https://github.com/kireinahasya/sistem-aset-ulbi.git
cd sistem-aset-ulbi
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

### Dataset contoh

Folder `database/seeders/data/` berisi dataset dummy (sintetis) untuk ruangan, logistik, dan mahasiswa. Dataset ini ikut repositori agar semua perangkat memakai data yang sama.

```sh
php artisan migrate --seed          # migrasi database lalu impor seluruh dataset
php artisan dataset:import          # impor ulang dataset tanpa reset database
php artisan dataset:import --only=mahasiswa
php artisan jadwal:impor jadwal.csv # impor jadwal ruangan (opsional)
```

Impor dataset aman dijalankan berulang. Akun mahasiswa yang sudah diaktifkan tidak ditimpa email atau kata sandinya.

Jadwal ruangan diimpor terpisah dari dataset contoh karena data resmi BAAK dan Sarpras belum tersedia. Format CSV: satu baris per ruangan per tanggal dengan kolom `kode_ruangan`, `tanggal` (YYYY-MM-DD), dan `jam_terpakai` (`09:00-11:00|13:00-15:00`, `KOSONG`, atau `PENUH`) dalam WIB 08.00–17.00. Seluruh impor dibatalkan jika ada baris yang salah; gunakan `--ganti` untuk mengganti jadwal yang sudah tersimpan. Contoh file uji tersedia di `tests/Fixtures/jadwal-uji.csv`.

Jika proyek sudah tersiapkan, jalankan `php artisan serve` dari folder proyek, lalu buka alamat berikut.

| Halaman | Alamat lokal |
| --- | --- |
| Beranda, kalender, dan pencarian | http://127.0.0.1:8000 |
| Login Peminjam atau Admin | http://127.0.0.1:8000/masuk |
| Registrasi Peminjam | http://127.0.0.1:8000/daftar |
| Pemulihan kata sandi | http://127.0.0.1:8000/lupa-kata-sandi |
| Katalog ruangan | http://127.0.0.1:8000/ruangan |
| Katalog sarana | http://127.0.0.1:8000/sarana |
| Formulir peminjaman | http://127.0.0.1:8000/peminjaman/baru |
| Pengajuan saya (setelah masuk) | http://127.0.0.1:8000/peminjaman/saya |
| Contoh detail Ruangan 101 | http://127.0.0.1:8000/ruangan/r-vok-101 |
| Contoh detail sarana | http://127.0.0.1:8000/sarana/l-sar-001 |
| Jadwal dan stok | http://127.0.0.1:8000/jadwal-stok |

Tampilan mengikuti ketersediaan tabel `rooms`. Sebelum migrasi atau selama tabel belum ada, beranda, formulir peminjaman, dan `/jadwal-stok` memakai data contoh Ruang A–E. Setelah `php artisan migrate` dan dataset ruangan diimpor, pencarian Best-Fit, formulir, dan halaman jadwal-stok membaca database. Jika jadwal belum diimpor, tanggal ditandai (–) dan ketersediaan ruangan perlu dikonfirmasi kepada pengelola; setelah `php artisan jadwal:impor` dijalankan, ruangan yang bentrok disisihkan dan ruangan dengan jadwal tersedia diprioritaskan.

Untuk mencoba mode data contoh, pilih **17 November 2026**, pukul **11.00–12.00 WIB**, untuk **35 peserta**, dengan fasilitas **AC dan proyektor**. Ruang A muncul pertama dengan sisa kapasitas 5 kursi.

Akun mahasiswa masuk dengan NPM dan kata sandi. Pada registrasi, NPM dan program studi harus sesuai data mahasiswa pada dataset, lalu mahasiswa membuat email dan kata sandi. Mahasiswa dapat meminta tautan atur ulang kata sandi melalui halaman lupa kata sandi.

Dari detail ruangan, klik **Pinjam ruangan dan sarana**. Dari detail sarana, klik **Pilih sarana**. Isian ruangan atau sarana langsung terbawa ke formulir. Ruangan dan seluruh sarana tambahan dipilih dalam satu formulir, memakai satu jadwal, dan ditinjau dalam satu ringkasan pengajuan. Pilihan dari hasil rekomendasi juga membawa tanggal, jam, dan jumlah peserta.

Klik **Periksa pengajuan** untuk memeriksa kelengkapan isian, kapasitas, bentrok jadwal ruang, stok sarana, serta format dan ukuran PDF. Pada mode katalog, server memeriksa ulang status ruangan, kapasitas, dan jadwal saat tombol ditekan; ringkasan tidak dibuka jika jadwal bentrok, belum tercatat, atau pemeriksaan gagal. Dokumen bersifat opsional dan dibatasi 5 MB pada antarmuka. Ketentuan ini masih dapat disesuaikan dengan prosedur Logistik ULBI.

Ringkasan dapat dibuka dan diperbaiki melalui **Ubah isian**. Sebelum masuk, tombol **Masuk untuk melanjutkan** menyimpan isian sementara di sesi lalu membuka halaman login; setelah masuk atau mendaftar, isian ditampilkan kembali di formulir. Setelah masuk, tombol **Kirim pengajuan** menyimpan pengajuan ke database dengan status awal **Menunggu persetujuan** dan menampilkan nomor pengajuan. Server memeriksa ulang ruangan, kapasitas, jadwal, stok sarana, dan lampiran; pengiriman ulang dengan kunci pengiriman yang sama tidak mencatat pengajuan ganda. Jika ruangan dikelola BAAK dan ada sarana yang dipilih, surat tambahan untuk Sarpras wajib dilampirkan. Lampiran PDF (maksimal 5 MB per file) disimpan privat di `storage/app/private/pengajuan` dan hanya dapat diunduh oleh pemilik pengajuan melalui halaman **Pengajuan saya**.

Stok sarana pada formulir berasal dari kolom `siap_pinjam` dataset logistik. Saat pengajuan dikirim, server mengurangi stok dengan alokasi pengajuan berstatus **Disetujui** atau **Sedang dipinjam** yang waktunya bertumpang tindih, dihitung dari puncak pemakaian bersamaan. Alokasi ruangan berstatus yang sama juga menutup slot pada kalender, detail ruangan, pemeriksaan jadwal, dan pengajuan baru. Keputusan admin untuk menyetujui atau menolak pengajuan belum tersedia; status tersebut disiapkan untuk tahap berikutnya.

## Katalog dan foto ruangan

Lihat [panduan katalog dan galeri foto](docs/katalog-ruangan.md) untuk cara impor dataset ruangan dan menambahkan foto asli per ruang. Di mode data contoh, kalender memakai slot contoh. Di mode katalog, kalender menampilkan jumlah ruangan dengan jam kosong dari jadwal yang sudah diimpor; tanda (–) berarti jadwal tanggal tersebut belum tercatat. Detail ruangan dan `/jadwal-stok` juga dapat menampilkan jam kosong per tanggal.

## Katalog dan foto sarana

Lihat [panduan katalog dan foto sarana](docs/katalog-sarana.md) untuk sumber foto referensi, kredit dan lisensi, serta penggantian dengan dokumentasi inventaris. Foto referensi harus mencantumkan pembuat, sumber, dan lisensi. Jika belum ada foto yang boleh digunakan, katalog menampilkan keterangan bahwa foto belum tersedia.

## Dokumentasi rancangan

Dokumen berikut tersedia di cabang pengembangan.

- [User flow dan alur halaman](https://github.com/kireinahasya/sistem-aset-ulbi/blob/fitur/beranda-aset/docs/alur-prototipe.md)
- [Peran, daftar use case, dan skenario peminjaman](https://github.com/kireinahasya/sistem-aset-ulbi/blob/fitur/beranda-aset/docs/use-case.md)
- [Use Case Diagram](https://github.com/kireinahasya/sistem-aset-ulbi/blob/fitur/beranda-aset/docs/use-case.svg)

## Tahap pengembangan berikutnya

1. Membuat status, riwayat, alasan penolakan, dan notifikasi website.
2. Melengkapi halaman Admin Logistik dan laporan.
3. Memeriksa alur prototipe di laptop dan ponsel sebelum melanjutkan implementasi transaksi menggunakan MySQL.
