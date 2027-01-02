# Rekap Kegiatan Santri

Sistem web presensi dan rekapitulasi kehadiran santri untuk Pondok Pesantren Syech Ahmad Chatib Al Minangkabawi. Presensi pelajaran dicatat per kelas dan jam pelajaran sesuai jadwal mingguan (menggantikan PBM lama); Salat Zuhur dan Salat Asar masih dicatat sebagai kegiatan, begitu pula kegiatan pengasuhan (Tahfiz, Salat Subuh, Salat Magrib, Salat Isya). Setiap salat merupakan kegiatan terpisah agar dapat direkap per salat.

## Peran pengguna

| Peran | Kewenangan |
|---|---|
| Admin | Mengelola data santri, kelas, guru, mata pelajaran, jam pelajaran, jadwal, kalender akademik, kegiatan, status kehadiran, dan akun pengguna termasuk penugasan kelas ke petugas akademik; melihat seluruh rekapitulasi. Admin tidak mencatat presensi. |
| Petugas akademik | Memantau dan melengkapi presensi pelajaran semua jam pada kelas yang ditugaskan kepadanya (menu Jadwal Hari Ini), mencatat presensi Salat Zuhur dan Salat Asar; melihat rekap akademik dan rekap lingkup akademik. |
| Guru | Masuk dengan akun sendiri; mencatat presensi hanya pada kelas dan jam yang ia ajar (menu Mengajar Hari Ini), melihat jadwal mengajar mingguan dan rekap jam yang diajarnya. |
| Petugas pengasuhan | Mencatat presensi Tahfiz, Salat Subuh, Salat Magrib, dan Salat Isya; melihat rekap lingkup pengasuhan. |
| Staf / Wakur | Melihat seluruh rekapitulasi, memfilter periode/kegiatan/santri, mencetak, dan menyimpan PDF. Tidak mencatat presensi. |

Status kehadiran bersifat global untuk semua kegiatan: **Hadir**, **Izin**, **Sakit**, dan **Alpa**. Baris yang dikosongkan tidak dihitung sebagai Alpa.

## Presensi akademik per kelas dan jam pelajaran

- Master data: **Kelas** (santri memiliki kelas), **Guru** (akun masuk dibuat di Data Pengguna dengan peran Guru, lalu ditautkan ke data guru), **Mata Pelajaran**, dan **Jam Pelajaran** per hari Senin-Sabtu. Jam pelajaran adalah satuan yang durasinya diatur admin (mis. 45 menit) dan boleh berbeda antarhari.
- **Jadwal Pelajaran** mingguan per kelas; mata pelajaran beberapa jam diinput sekali sebagai rentang (mis. jam 1-2) dan tersimpan per jam. Centang beberapa kelas sekaligus untuk kelas gabungan. Guru yang sudah mengajar mapel lain pada jam yang sama ditolak.
- **Kalender Akademik** per tanggal: Normal, Libur (tidak ada sesi), atau Jadwal khusus (memakai jadwal hari lain dan/atau menambah, mengubah, meniadakan sesi per kelas; sesi tambahan bisa kegiatan bebas seperti Class Meeting dan tetap diabsen per kelas; sesi yang ditiadakan tidak dihitung Alpa).
- Admin menugaskan kelas ke petugas akademik lewat checklist di Data Pengguna. Satu kelas hanya dipegang satu petugas; satu petugas boleh memegang beberapa kelas dan hanya melihat/mengisi kelasnya.
- Jam berurutan dengan mapel dan guru yang sama diisi dalam **satu lembar**, begitu pula kelas gabungan milik guru. Status tetap tersimpan **per jam pelajaran** (santri bisa Hadir jam 1 dan Alpa jam 2), dengan tombol Semua Hadir dan Salin dari jam sebelumnya, alasan perubahan wajib, riwayat perubahan, dan perlindungan revision.
- **Guru pengganti**: buat Jadwal khusus di Kalender Akademik untuk tanggal itu, lalu tambahkan sesi dengan guru penggantinya. Petugas akademik kelas juga dapat mengisi jam tersebut.
- **Absen Mingguan Kelas** menampilkan santri x jam pelajaran selama Senin-Sabtu seperti absen kertas, dapat dicetak, dan menandai santri yang Alpa setelah hadir pada jam sebelumnya di hari yang sama (indikasi cabut).
- **Rekap Akademik** menampilkan progres pengisian per kelas per hari, total, serta rekap per santri, per mata pelajaran/kegiatan, dan per guru. Admin dan Wakur melihat semua; petugas akademik hanya kelasnya.
- Kegiatan PBM lama diarsipkan oleh migrasi dan tidak dapat diisi lagi; riwayat presensi PBM lama tetap tersimpan dan tampil di rekap kegiatan.

## Profil publik pesantren

Halaman profil tersedia tanpa login di `/` (nama rute `profil`). Alamat lama `/profil-pesantren` dan `/profil` dialihkan permanen ke `/`. Setelah masuk, petugas diarahkan ke dashboard di `/dashboard` (nama rute `dashboard`). Halaman profil memuat profil, visi-misi, jenjang pendidikan, rutinitas santri, galeri, informasi penerimaan santri baru, kontak, serta tautan menuju sistem rekap. Tautan ke profil juga ditambahkan pada halaman login.

## Jalankan secara lokal

Butuh PHP 8.3+, Composer 2, MySQL 8/InnoDB, dan ekstensi `pdo_mysql`. Di Laragon gunakan `project/public` sebagai document root. Tidak perlu Node.js untuk menjalankan aplikasi.

1. Dari root repo, jalankan `composer install`, lalu salin `env.example` menjadi `.env`.
2. Buat schema MySQL kosong `santri_demo` dan pengguna MySQL yang hanya dapat mengakses schema itu. Isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
3. Jalankan:

   ```sh
   php artisan key:generate
   php artisan migrate
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   Buka `http://127.0.0.1:8000/login`. Jika menggunakan URL Laragon, sesuaikan `APP_URL`.

### Demo daring lewat tunnel (gratis, sementara)

Untuk memperlihatkan aplikasi kepada klien tanpa hosting berbayar, jalankan dari PowerShell:

```powershell
.\demo-online.ps1
```

Skrip menyalakan Laravel lalu membuat URL `https://*.trycloudflare.com` memakai Cloudflare Quick Tunnel. URL berubah setiap kali skrip dijalankan dan hanya aktif selama komputer menyala. Unduh `cloudflared.exe` dari Cloudflare, letakkan di `..\tools\cloudflared.exe`, atau set `CLOUDFLARED_PATH`. Untuk produksi, tetap gunakan hosting dengan domain tetap dan HTTPS.


### Pilih cara mengisi data awal

- **Data fiktif:** sebelum memasukkan data lain, jalankan `php artisan db:seed --class=DemoSeeder`, lalu opsional `php artisan db:seed --class=DemoAttendanceSeeder` untuk mengisi contoh presensi dua hari. Seeder master membuat 13 santri fiktif, 6 kegiatan, 4 status global, dan empat akun: `admin@gmail.com`, `akademik@gmail.com`, `pengasuhan@rekap.test`, serta `wakur@rekap.test`, lalu memanggil `AcademicDemoSeeder`: kelas 7 Wustha, 7 SMP, dan 8 Wustha, mapel, jam pelajaran, jadwal mingguan, serta akun guru `guru1@rekap.test` sampai `guru4@rekap.test`. `AcademicDemoSeeder` juga dapat dijalankan sendiri bila santri dan akun sudah ada tetapi data akademik masih kosong. Semua memakai kata sandi `password`. Seeder hanya berjalan pada `local`/`testing` (atau saat `DEMO_SEED=true`) dan menolak basis data yang sudah berisi master.
- **Data operasional:** jangan jalankan seeder demo. Jalankan `php artisan app:create-admin alamat-email-admin`, lalu ganti kata sandi saat masuk. Admin mengisi data santri, kegiatan beserta jenis dan petugasnya, status resmi, dan akun petugas. Gunakan HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, dan `SESSION_SECURE_COOKIE=true`. Simpan cadangan DB dan `APP_KEY` secara terpisah. Jangan menggunakan data nyata pada schema demo atau tes.

## Deploy ke Railway

Hubungkan service aplikasi ke branch `main` dan tambahkan MySQL di project yang sama. Di service aplikasi, isi variabel berikut (ganti `MySQL` jika nama service database berbeda):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
SESSION_SECURE_COOKIE=true
DB_CONNECTION=mysql
DB_URL=${{MySQL.MYSQL_URL}}
RAILPACK_PHP_EXTENSIONS=pdo_mysql
LOG_CHANNEL=stderr
```

Buat `APP_KEY` baru dengan `php artisan key:generate --show`, lalu simpan sebagai variabel service. Buat domain publik untuk aplikasi saja; MySQL tetap privat. Railpack menjalankan migrasi saat startup. Setelah deploy, cek `/up` dan `/login`, lalu buat admin via SSH dengan `php artisan app:create-admin alamat-email-admin`. Jangan jalankan seeder demo di Railway.

## Alur kerja

1. Petugas memilih kegiatan dan tanggal, memilih status setiap santri, lalu menekan **Simpan presensi**. Baris kosong bukan Alpa. Hitungan **tersimpan di halaman ini** hanya mencakup baris pada halaman aktif. Jika JavaScript aktif, browser memperingatkan saat halaman ditinggalkan sebelum perubahan disimpan. Koreksi perlu alasan; jika petugas lain lebih dulu menyimpan, muat ulang sesi sebelum mencoba lagi.
2. Admin atau Staf/Wakur membuka **Rekap per kegiatan** untuk melihat matriks jumlah Hadir/Izin/Sakit/Alpa tiap kegiatan, **Rekap per santri** untuk melihat total setiap santri (dapat dibuka per santri), dan **Filter periode** untuk mengganti rentang tanggal. **Buka versi cetak** memakai filter yang sudah diterapkan; dialog cetak browser dapat menyimpan PDF.
3. Petugas akademik dan pengasuhan hanya melihat rekap pada lingkupnya masing-masing.

## Pengujian

Salin `env.example` ke `.env.testing`, set `APP_ENV=testing`, `DB_DATABASE=santri_test`, dan pakai pengguna MySQL terpisah yang hanya memiliki akses ke schema tersebut. Jalankan `php artisan key:generate --env=testing`. Feature test mengulang migrasi schema `santri_test`; jangan isi schema ini dengan data nyata.

```sh
php artisan test
```

Dump database dan dokumen serah terima tidak disimpan di repo ini. Gunakan seeder jika perlu data fiktif untuk pengujian lokal.
