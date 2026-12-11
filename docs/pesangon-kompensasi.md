# Pesangon dan kompensasi

Menu **Kontrak & Gaji → Pesangon & Kompensasi** (`/admin/pesangon`). Tidak mengubah status kerja, payroll reguler, maupun saldo cuti HRIS.

## Akses dan alur

Buat/pilih peran melalui **Peran dan Akses** dan berikan menu berikut kepada tiga orang berbeda. Preset `Staff HI`, `Supervisor Payroll`, dan `Supervisor HI` tersedia; modul tidak memberikan akses baru kepada akun HR yang sudah ada.

| Pelaku             | Menu akses          | Tugas                                                                                                       |
| ------------------ | ------------------- | ----------------------------------------------------------------------------------------------------------- |
| Staf HI            | `severance_staff`   | Unggah, lengkapi draf miliknya, tentukan pasal/tanggal/ongkos, kirim ke Payroll; cetak/export setelah final |
| Supervisor Payroll | `severance_payroll` | Periksa lalu setujui tiga komponen upah dari V Payslip                                                      |
| Supervisor HI      | `severance_hi`      | Periksa hak yang berlaku, lengkapi nominal hak lain jika ada, lalu periksa pratinjau dan setujui final          |

Super Admin dapat mengelola seluruh batch, memperbaiki/mengirim draf, menjalankan kedua tahap persetujuan termasuk untuk pengajuan sendiri, serta mencetak/mengexport hasil final. Akun dan waktu pada setiap tindakan tetap direkam. Sisa cuti dan pemeriksaan pratinjau tetap wajib; tahap Payroll harus selesai sebelum tahap HI.

Untuk akun selain Super Admin, pembuat, penyetuju Payroll, dan penyetuju HI wajib berbeda. Akses menu tidak otomatis memberikan akses slip gaji lain. Staf hanya dapat membaca/mengexport batch miliknya. Supervisor melihat pengajuan yang sudah dikirim. Pengembalian wajib memuat alasan dan menghapus persetujuan upah sehingga kedua tahap harus diulang. Hasil final terkunci; perubahan sumber sesudah persetujuan tidak mengubah arsip. Halaman detail menampilkan langkah berikutnya dan alasan jika suatu akun tidak dapat memberikan persetujuan.

## Sumber dan aturan

-   Kartu verifikasi upah menampilkan NIK, nama, perusahaan/area kerja, departemen, divisi, posisi, jabatan, status karyawan/kerja, tanggal masuk/akhir kerja, dan masa kerja. Identitas/tanggal mengikuti pengajuan; unit, posisi, jabatan, dan status dibaca dari HRIS saat halaman dibuka. Data yang belum tersedia ditandai `—`. Gaji pokok, Tunjangan Pengawas, tunjangan masa kerja, dan total upah dasar tetap memakai sumber FULL atau snapshot upah yang telah disetujui.
-   Referensi format: `MASTER PERHITUNGAN PESANGON 2025.xlsx` dan file pengajuan yang diberikan pengguna. Kedua file asli tidak diubah/disalin ke repositori.
-   Header pengajuan di baris 7: NIK B, alasan L, ongkos pulang M (kolom lama belum berjudul), pasal R. Maksimal 5 MB, satu sheet, 10.000 baris. Unduh template dari menu. NIK harus disimpan sebagai teks untuk mempertahankan nol awal.
-   Nama dan tanggal masuk memakai HRIS; biodata pelengkap file dipertahankan sebagai nilai/cache, tanpa menjalankan formula/link eksternal. Formula NIK/alasan/ongkos/pasal ditolak. Kolom gaji/cuti unggahan diabaikan. Format kosong sampai baris Excel paling bawah tidak dihitung sebagai pegawai.
-   V Payslip dibaca melalui koneksi `epayslip`; identitas NIK dan KTP harus cocok tepat satu akun. Pilih slip berstatus `FULL` terakhir dengan `akhir_periode <= tanggal akhir kerja`, lalu urut ID terbaru. `PRORATE`, slip masa depan, dan nilai take-home tidak digunakan; tidak ada perhitungan balik prorata.
-   `gaji_pokok` → gaji pokok; `tunj_pengawas` → tunjangan jabatan; `tunj_mk` → tunjangan masa kerja. Koefisien jabatan tidak dimasukkan. Persetujuan menyimpan nominal, ID/periode sumber dan hash. Jika sumber berubah sejak tampil di layar, Payroll harus memeriksa ulang.
-   Upah bulanan dasar pesangon dan kompensasi memakai tiga komponen tetap yang diverifikasi. Penggantian cuti mengikuti master perusahaan, yaitu **gaji pokok / 25 × sisa cuti**. Supervisor HI mengisi sisa cuti yang belum diambil dan belum gugur, termasuk angka 0. Penggantian hak lain sesuai perjanjian kerja, peraturan perusahaan, atau PKB dapat diisi saat pemeriksaan HI untuk PHK dalam aturan baru.
-   Perhitungan mencakup hari terakhir dan membulatkan setiap komponen hingga dua desimal. Hasil menunjukkan hak **bruto sebelum pajak**.

### Pemilihan aturan menurut tanggal akhir kerja

-   **Sebelum 28 Oktober 2026**, HRIS memakai versi master PP 35/2021 yang sudah ada, termasuk pengali pasal lama dan kompensasi PKWT berdasarkan bulan penuh. Hasil yang telah disetujui tetap menggunakan versi dan nilai pada arsipnya.
-   **Mulai 28 Oktober 2026**, pilih alasan PHK sesuai UU 27/2026. Pesangon menggunakan tabel Pasal 232 ayat (2) sebesar 1–9 bulan upah dasar sebelum pengali. UPMK menggunakan tabel ayat (3), dari 2 bulan upah mulai 3 tahun hingga 10 bulan upah mulai 24 tahun. Pengali mengikuti alasan PHK, misalnya **1× pesangon dan 1× UPMK** untuk pelanggaran setelah surat peringatan (Pasal 244), **2× dan 2×** untuk permohonan pekerja sesuai Pasal 246, serta **2× dan 1×** untuk pensiun (Pasal 247). [Naskah resmi UU 27/2026, Pasal 232–249](https://peraturan.bpk.go.id/Download/425330/UU%20Nomor%2027%20Tahun%202026.pdf#page=98)
-   Untuk alasan yang berhak atas **uang pisah**, HRIS menggunakan acuan satu bulan upah sesuai Pasal 233 serta mengambil nominal yang lebih tinggi jika diatur perusahaan. Nilai master pengunduran diri dan mangkir ikut dibandingkan. Isi nominal ketentuan perusahaan yang lebih menguntungkan pada tahap pemeriksaan HI jika berlaku. [UU 27/2026, Pasal 233](https://peraturan.bpk.go.id/Download/425330/UU%20Nomor%2027%20Tahun%202026.pdf#page=99)
-   Untuk **kompensasi PKWT**, gunakan Pasal 88 dalam daftar alasan. Besarannya adalah masa PKWT yang sudah dijalani dibagi 12, dikali upah bulanan, dengan syarat minimal satu bulan terus-menerus. Hitung tiap segmen PKWT dan perpanjangannya yang belum dibayar. Untuk periode dengan sisa hari, HRIS membagi sisa hari dengan jumlah hari pada bulan kerja berikutnya, yaitu jarak antara dua tanggal ulang bulan dari awal segmen kontrak. Ini konvensi penghitungan HRIS karena PP belum menetapkan pembagi khusus untuk sisa hari. [UU 27/2026, Pasal 88 dan 310](https://peraturan.bpk.go.id/Details/359755/uu-no-27-tahun-2026-pelindungan-ketenagakerjaan) · [PP 35/2021, Pasal 15–17](https://peraturan.bpk.go.id/Download/154582/PP%20Nomor%2035%20Tahun%202021.pdf#page=11)
-   Untuk impor dengan tanggal akhir kerja dalam aturan baru, kolom R menerima pasal baru dan memetakan kode lama 16, 50, 51, 52(1), dan 56 ke padanan yang sesuai. Periksa ulang alasan untuk kode lama 40, 52(2), atau 55, lalu gunakan pasal yang sesuai atau kosongkan kolom R untuk dilengkapi pada draf.

### Kasus yang diperiksa oleh HI

Gunakan pemeriksaan manual untuk gugatan yang terdaftar di PHI sebelum 28 Oktober 2026 (Pasal 300), upah harian atau satuan hasil (Pasal 234), ganti rugi pengakhiran PKWT (Pasal 90), kelayakan PKWT dalam kasus khusus, manfaat pensiun (Pasal 248), kesepakatan pada usaha mikro/kecil dan hubungan pekerjaan tertentu (Pasal 250–251), serta pajak. Pengajuan ini memakai data upah bulanan dari V Payslip FULL. [Naskah resmi UU 27/2026](https://jdih.setneg.go.id/detailperaturan?jns=UU&no=27&thn=2026)

## Pemasangan

Tidak ada paket baru. Gunakan runtime dan dependensi proyek saat ini (checkout ini menggunakan Laravel 13/PHP >=8.3).

```sh
php artisan migrate --path=database/migrations/2026_11_15_000001_create_severance_requests_table.php
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

Impor dan export menggunakan `import_histories`/`import_history_items` yang sudah ada. Satu tabel baru menyimpan pengajuan dan riwayat persetujuannya; kolom unique di history mencegah dispatch berulang. Constraint NIK + tanggal akhir kerja mencegah pengajuan ganda lintas batch. Migrasi hanya menambah struktur. Jangan rollback setelah digunakan sebelum membackup arsip dan memastikan data baru boleh dihapus.

Antrean default `database`, queue mengikuti default koneksi. Opsional: `SEVERANCE_QUEUE_CONNECTION`, `SEVERANCE_QUEUE`. Worker/cron yang sudah memproses queue tersebut dapat digunakan. Timeout job 300 detik; `retry_after` harus lebih besar dari 360 detik. Contoh cPanel (sesuaikan path dan nama queue jika dikustomisasi):

```sh
/usr/local/bin/php /home/USERNAME/project/artisan queue:work database --stop-when-empty --max-time=600 --timeout=300 --tries=3
```

Gunakan satu proses cron aktif untuk queue ini. Pastikan koneksi V Payslip dapat dibaca dan direktori storage privat dapat ditulis. Jangan menaruh arsip/file sumber pada folder publik.

## Kegagalan dan keluaran

Status antrean, jumlah dibaca/berhasil/gagal, dan alasan gagal muncul di halaman batch/Riwayat Export. Polling 5 detik berhenti setelah selesai/gagal atau 10 menit; Refresh status tersedia. Baris gagal tidak diajukan. Unggah ulang hanya baris yang gagal setelah memperbaiki data. Untuk kegagalan proses sementara, gunakan **Coba lagi** pada batch yang sama agar baris yang sudah tersimpan tidak digandakan.

File sumber disimpan privat dan dihapus setelah impor selesai. Sumber proses yang gagal dipertahankan untuk retry. File export disimpan privat dan diunduh melalui endpoint dengan pemeriksaan pemilik. Retensi arsip/file gagal mengikuti kebijakan penyimpanan organisasi; modul tidak menghapus arsip final otomatis.

Staf dapat memilih satu/beberapa baris final pada halaman aktif, atau **Export semua final**. Maksimal 1.000 pengajuan per export Excel; hasil berisi `PENGAJUAN` dan `RINCIAN HITUNG` dengan nilai tetap yang sudah disetujui. Cetak pilihan maksimal 50 pengajuan. Cetak batch menggunakan A4 portrait dengan empat pengajuan per lembar (2 × 2); sisa pengajuan lanjut ke lembar berikutnya. Isi yang panjang diperkecil agar tetap utuh dalam kotaknya. Cetak satu pengajuan tetap satu lembar A4 landscape. Melalui dialog cetak browser (termasuk Simpan PDF), pilih **1 halaman per lembar**, karena susunan 2 × 2 sudah disiapkan aplikasi. Tidak menjalankan pembayaran atau mengirim pesan/email.

Pratinjau, hasil final, cetak, dan rincian Excel menampilkan komponen yang berlaku serta totalnya. Perhitungan PKWT menampilkan A. Kompensasi dan B. Total. Pasal dan versi pada hasil final berasal dari snapshot persetujuan. File export yang sudah dibuat tersedia pada riwayatnya.

## Verifikasi

```sh
php vendor/bin/phpunit tests/Unit/SeveranceCalculatorTest.php tests/Feature/SeveranceWorkflowTest.php --do-not-cache-result
node --check public/assets/js/severance.js
```

Tes menggunakan identitas, upah dan database SQLite sementara. Cakupan: batas masa kerja/pengali, FULL versus PRORATE/slip masa depan, input cuti kosong/nol, pemisahan tiga pelaku, sumber/pratinjau yang berubah, pengiriman ulang, pengembalian untuk revisi, data final terkunci, akses pemilik, serta cetak/export. Tampilan diuji pada desktop dan lebar ponsel 390 piksel dengan data sintetis.

Untuk pemeriksaan manual di lingkungan uji, buka satu draf sintetis dan ubah tanggal akhir kerja dari 27 ke 28 Oktober 2026. Pastikan pilihan berpindah dari PP 35/2021 ke UU 27/2026. Lanjutkan persetujuan Payroll dan pratinjau HI. Cocokkan pasal, nominal, dan versi aturan pada hasil final, cetak, serta sheet **RINCIAN HITUNG**.
