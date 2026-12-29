# Katalog sarana tambahan

Katalog membaca tabel `equipment` dari dataset logistik yang sudah diimpor. Perubahan ini tidak memerlukan migrasi atau impor ulang. Foto dipetakan dengan kode logistik agar tidak mengubah CSV dan database ketika foto diganti.

## Foto sarana

- Foto referensi disimpan secara lokal di `public/assets/equipment/references/`. Foto ini bukan foto inventaris ULBI dan tidak menyatakan merek, model, atau kondisi sebenarnya.
- Untuk mengganti dengan dokumentasi asli, simpan foto yang telah diizinkan oleh kampus ke `public/assets/equipment/{slug}/01.jpg` (atau `.jpeg`, `.png`, `.webp`). Contoh: `public/assets/equipment/l-sar-001/01.jpg`. Foto asli diprioritaskan tanpa perlu mengubah dataset.
- Sarana yang belum mempunyai foto akan menampilkan pesan yang sesuai, bukan gambar barang yang berbeda.
- Salinan foto referensi mengalami penyesuaian ukuran, latar transparan ke putih bila diperlukan, orientasi, dan format WebP untuk web; hak cipta dan lisensi masing-masing foto tetap mengikuti sumber. Kredit tampil pada halaman detail.

## Sebelum menambahkan foto referensi

1. Cocokkan jenis barang dengan kode logistik. Periksa izin penggunaan dan perubahan gambar pada halaman sumber.
2. Catat judul, pembuat, tautan sumber, nama dan tautan lisensi di `config/equipment-photos.php` dan pada tabel di bawah. Cantumkan perubahan pada gambar dalam kredit.
3. Simpan hanya berkas yang siap ditampilkan ke folder publik. Jalankan `php artisan test --compact tests/Feature/EquipmentCatalogTest.php` dan periksa kredit di halaman detail.

Layar proyektor portabel (L-SAR-006), mimbar (L-SAR-007), kursi Futura (L-SAR-023), dan meja registrasi (L-SAR-032) masih menunggu foto yang diizinkan. Keempat sarana tetap dapat dipilih selama tersedia.

## Sumber foto referensi

| Kode | Sumber asli (Wikimedia Commons) | Pembuat | Lisensi |
|---|---|---|---|
| L-SAR-001 | [Wireless microphone.JPG](https://commons.wikimedia.org/wiki/File:Wireless_microphone.JPG) | wikidienst | [CC BY-SA 3.0 DE](https://creativecommons.org/licenses/by-sa/3.0/de/) |
| L-SAR-002 | [ATHandheld.png](https://commons.wikimedia.org/wiki/File:ATHandheld.png) | BCampbell (WMF) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-003 | [ION Audio Total PA Apex Speaker.jpg](https://commons.wikimedia.org/wiki/File:ION_Audio_Total_PA_Apex_Speaker.jpg) | TaurusEmerald | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-004 | [AudioMixer.jpg](https://commons.wikimedia.org/wiki/File:AudioMixer.jpg) | Morningfrost | [Public domain](https://creativecommons.org/publicdomain/mark/1.0/) |
| L-SAR-005 | [EPSON CH-TW5400 LCD PROJECTOR.jpg](https://commons.wikimedia.org/wiki/File:EPSON_CH-TW5400_LCD_PROJECTOR.jpg) | Dinkun Chen | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-008 | [Lifetime Folding Chair.jpg](https://commons.wikimedia.org/wiki/File:Lifetime_Folding_Chair.jpg) | Tonniedixon | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) |
| L-SAR-009 | [Folding table.jpg](https://commons.wikimedia.org/wiki/File:Folding_table.jpg) | TurnedOut | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-010 | [45 coffee table.webp](https://commons.wikimedia.org/wiki/File:45_coffee_table.webp) | Mobilart Meubles & Décor | [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/) |
| L-SAR-011 | [Canape - 2025-06-28.jpg](https://commons.wikimedia.org/wiki/File:Canape_-_2025-06-28.jpg) | Jeangagnon | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-014 | [Indonesian flag.jpg](https://commons.wikimedia.org/wiki/File:Indonesian_flag.jpg) | ProjectManhattan | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) |
| L-SAR-016 | [Kabeltrommel ip97.jpg](https://commons.wikimedia.org/wiki/File:Kabeltrommel_ip97.jpg) | Florian Schäffer | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) |
| L-SAR-017 | [Fresnel Spotlight.jpg](https://commons.wikimedia.org/wiki/File:Fresnel_Spotlight.jpg) | Driken | [Public domain](https://creativecommons.org/publicdomain/mark/1.0/) |
| L-SAR-018 | [Camera tripod.jpg](https://commons.wikimedia.org/wiki/File:Camera_tripod.jpg) | deavmi | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-019 | [Standing fan.jpg](https://commons.wikimedia.org/wiki/File:Standing_fan.jpg) | Taoheedah | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-024 | [Desktop microphone stand.jpg](https://commons.wikimedia.org/wiki/File:Desktop_microphone_stand.jpg) | Bubba73 (Jud McCranie) | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) |
| L-SAR-025 | [PresRemote.png](https://commons.wikimedia.org/wiki/File:PresRemote.png) | BCampbell (WMF) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-027 | [Canon EOS750D.jpg](https://commons.wikimedia.org/wiki/File:Canon_EOS750D.jpg) | Badhon7010 | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-035 | [FullSizeRenderfutsal.jpg](https://commons.wikimedia.org/wiki/File:FullSizeRenderfutsal.jpg) | El hassine | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-036 | [Basketball.jpeg](https://commons.wikimedia.org/wiki/File:Basketball.jpeg) | Reisio | [Public domain](https://creativecommons.org/publicdomain/mark/1.0/) |
| L-SAR-037 | [Volleyball ball.jpg](https://commons.wikimedia.org/wiki/File:Volleyball_ball.jpg) | Οσελότος | [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/) |
| L-SAR-026 | [Webcam Vivanco Pro USB Voip.jpg](https://commons.wikimedia.org/wiki/File:Webcam_Vivanco_Pro_USB_Voip.jpg) | Bultro | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |
| L-SAR-028 | [White Board.jpg](https://commons.wikimedia.org/wiki/File:White_Board.jpg) | Mps1995 | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) |
| L-SAR-031 | [Clear PVC Tents.jpg](https://commons.wikimedia.org/wiki/File:Clear_PVC_Tents.jpg) | Safetent | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/) |
| L-SAR-029 | [Poster session.jpg](https://commons.wikimedia.org/wiki/File:Poster_session.jpg) | TSolange | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) |
| L-SAR-030 | [Aufbau Fotostudio im Lokal K-4037.jpg](https://commons.wikimedia.org/wiki/File:Aufbau_Fotostudio_im_Lokal_K-4037.jpg) | Raimond Spekking | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

## Stok dan pengajuan

`siap_pinjam` adalah stok tercatat, bukan hasil perhitungan jadwal reservasi. Dataset contoh belum diverifikasi oleh Sarpras. Formulir dapat menerima pilihan sarana dan jumlah dari katalog, bersama ruangan atau tanpa ruangan. Pengajuan riil, validasi stok per tanggal, serta penyimpanan permohonan masih memerlukan alur backend tersendiri.
