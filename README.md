# KampusLMS - Kelompok 02

**URL Produksi (Live):** [https://kampuslms-kelompok-02.up.railway.app](https://kampuslms-kelompok-02.up.railway.app)

KampusLMS adalah Learning Management System akademik berbasis web untuk perguruan tinggi dengan tiga peran pengguna (**Administrator**, **Dosen Pengampu**, dan **Mahasiswa**), dilengkapi isolasi data anti-IDOR, penyimpanan berkas privat, antrean notifikasi asinkron, REST API v1, serta fitur diferensiasi **Rubrik Penilaian Bertingkat**.

---

## Anggota

Pembagian modul di bawah mencerminkan kontribusi nyata sepanjang pengembangan hingga Minggu 15 dan selaras dengan riwayat `git shortlog`:

| Nama | NIM | Akun Git (`git shortlog`) | Bagian yang Dikerjakan |
| :--- | :---: | :--- | :--- |
| **Chiko Dhiva Pramana** | 10241017 | `chikoci` | **Project Lead & Arsitektur**: Autentikasi web & lupa kata sandi, proteksi brute force & session fixation, layout utama, REST API v1 Sanctum + Resources, deployment Docker/Railway & guard idempoten seeder, perbaikan N+1 detail pengguna, serta audit & perapian kode Minggu 15. |
| **Bella Alviana** | 10241015 | `BellaAlviana` *(+ 1 commit awal `lalacantiks`)* | **Mata Kuliah, Materi & UI**: CRUD & Policy mata kuliah (`CoursePolicy`) dan materi privat (`MaterialPolicy`), form request validasi, komponen bell & optimisasi query detail kelas, halaman rekap pengumpulan kelas, serta penyesuaian UI/UX Blade responsif termasuk tampilan Rubrik Bertingkat. |
| **Dawwas Eryansyah Pratama** | 10241019 | `Dawassss` *(+ merge PR `DawwasErry`)* | **Tugas, Penilaian & Mobile UX**: CRUD & Policy tugas (`AssignmentPolicy`), alur pengumpulan & penilaian (`SubmissionPolicy`, `GradePolicy`), Rekap Nilai Kelas & Transkrip Nilai Mahasiswa, halaman error kustom (`419`/`500`), konfigurasi WITA & locale Indonesia, accordion & layout mobile, uji integrasi produksi (`docs/integrasi.md`), serta penyusunan laporan akhir (`docs/LaporanProyek.md`). |
| **Armansyah** | 10241013 | `Armansyah` *(+ 4 commit `kuahtelor`)* | **Keamanan, Queue, Cache & Fitur Diferensiasi**: `UserPolicy` & anti privilege escalation, skrip uji otorisasi (`scripts/test-authz.sh`), event & listener notifikasi asinkron (`SubmissionGraded`), dashboard metrics caching + auto-invalidation, serta backend & feature test **Rubrik Penilaian Bertingkat**. |

---

## Fitur

### Wajib
* **Autentikasi & Kontrol Sesi:** Login berbasis sesi, pembatasan percobaan login (`RateLimiter` 5 kali/menit), regenerasi ID sesi, lupa/reset kata sandi, dan registrasi akun terpusat oleh Administrator.
* **Otorisasi Multi-Peran & Anti-IDOR:** Pemisahan ketat peran `admin`, `dosen`, dan `mahasiswa` dengan Laravel Policies (`Gate::authorize`), query scoping di controller, serta pencegahan *privilege escalation* kolom `role`.
* **Manajemen Mata Kuliah & Peserta:** CRUD mata kuliah, penugasan dosen pengampu, serta pendaftaran/pengeluaran mahasiswa (`course_user` unique composite).
* **Materi Perkuliahan Privat:** Mendukung tipe berkas (`pdf`, `pptx`, `docx`), tautan eksternal (`link`), dan catatan teks (`text`); berkas disimpan di disk `local` (`storage/app/private`) dan diunduh via endpoint terotorisasi.
* **Penugasan & Pengumpulan Tugas:** Validasi ukuran dan tipe berkas pengumpulan di server, deteksi keterlambatan (`allow_late`, `is_late`), `updateOrCreate` per mahasiswa-tugas, dan pembersihan berkas lama otomatis.
* **Penilaian & Rekap Nilai:** Pemberian nilai & umpan balik khusus oleh dosen pengampu mata kuliah (`admin` hanya melihat), matriks nilai kelas terpaginasi, dan transkrip **Nilai Saya** mahasiswa dengan perhitungan persentase berbobot nilai maksimal.
* **Notifikasi Asinkron:** Event `AssignmentPublished` dan `SubmissionGraded` yang dikirim lewat database queue worker (`ShouldQueue`) dengan payload aman tanpa membocorkan nilai.
* **REST API v1 (Sanctum):** Endpoint `/api/v1/*` dengan Bearer token authentication, API Resource, rate limiting, dan kontrak error seragam.

### Diferensiasi: Rubrik Penilaian Bertingkat
* Dosen pengampu dapat menyusun rubrik penilaian per tugas yang terdiri atas beberapa **kriteria berbobot** (total bobot seluruh kriteria divalidasi tepat **100%**) dan **tingkatan performa** (`score_percentage` 0-100%).
* Saat dosen menilai submission memakai rubrik, skor tiap kriteria dihitung otomatis di model `RubricCriterion::calculateScore()` dan disimpan secara atomik ke `rubric_assessments` serta `grades` dalam satu `DB::transaction`.
* Mahasiswa dapat melihat rincian evaluasi rubrik pada submission miliknya sendiri (terlindungi anti-IDOR).
* Jika rubrik sudah pernah dipakai menilai (`Rubric::isAssessed()`), rubrik otomatis dikunci dari pengubahan atau penghapusan demi menjaga integritas riwayat nilai.

---

## Teknologi

* **Backend:** Laravel 12, PHP 8.4
* **Database:** MySQL 8.0
* **Frontend:** Blade Templates + Custom CSS (`public/css/style.css`; dependensi Vite & `@tailwindcss/vite` di `package.json` dipertahankan sebagai *scaffold* bawaan Laravel)
* **Autentikasi API & Antrean:** Laravel Sanctum, Database Queue Driver
* **Infrastruktur Produksi & CI:** Docker (`php:8.4-apache`), Railway Cloud Platform (HTTPS edge proxy), GitHub Actions

---

## Instalasi lokal

Disarankan menggunakan **Laravel Herd** (PHP 8.3+ / 8.4) dan **MySQL 8.0**:

1. Clone repositori dan masuk ke direktori proyek:
   ```bash
   git clone https://github.com/chikoci/kampuslms-kelompok-02.git
   cd kampuslms-kelompok-02
   ```
2. Install dependensi Composer (dan aset Node/Vite opsional jika menjalankan skrip `dev`):
   ```bash
   composer install
   # Opsional (styling utama sudah dilayani langsung oleh public/css/style.css):
   # npm install && npm run build
   ```
3. Salin konfigurasi environment dan buat kunci aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Sesuaikan kredensial database MySQL di berkas `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
5. Jalankan migrasi dan seeder data awal:
   ```bash
   php artisan migrate --seed
   ```
6. Jalankan queue worker di terminal terpisah dan nyalakan server lokal:
   ```bash
   php artisan queue:work
   php artisan serve
   ```
7. Akses aplikasi di `http://127.0.0.1:8000`.

---

## Akun demo

Untuk pengujian di **lingkungan lokal / CI**, seeder menyediakan tiga akun demo standar:

| Peran | Email | Kata Sandi Lokal | Hak Akses Utama |
| :--- | :--- | :---: | :--- |
| **Administrator** | `admin@kampuslms.test` | `password` | Mengelola pengguna, mata kuliah, pendaftaran peserta, dan audit ringkasan sistem. |
| **Dosen Pengampu** | `dosen@kampuslms.test` | `password` | Mengelola materi, tugas, rubrik penilaian bertingkat, serta menilai submission pada kelas yang diampu. |
| **Mahasiswa** | `mahasiswa@kampuslms.test` | `password` | Mengakses materi & tugas kelas yang diikuti (Course 1-4), mengumpulkan tugas, melihat rincian rubrik/nilai, dan memeriksa notifikasi (ditolak dari Course 5). |

> **Catatan Keamanan Produksi:** Kata sandi demo untuk server produksi publik tidak ditulis di `README.md` ini sesuai ketentuan keamanan proyek; informasi verifikasi dan pengelolaan lingkungan produksi mengacu pada [`docs/deployment.md`](docs/deployment.md).

---

## Menjalankan test

Pastikan seluruh unit & feature test serta pemeriksaan gaya kode berjalan hijau sebelum melakukan merge ke `main`:

```bash
# 1. Jalankan seluruh suite pengujian PHPUnit (MySQL)
php artisan test

# 2. Cek kesesuaian gaya kode PHP dengan Laravel Pint
./vendor/bin/pint --test

# 3. Jalankan skrip verifikasi otorisasi & anti-IDOR end-to-end (dengan server lokal menyala)
bash scripts/test-authz.sh http://127.0.0.1:8000
```

Pengujian otomatis ini juga berjalan pada setiap Pull Request ke `main` melalui workflow GitHub Actions (`.github/workflows/ci.yml`).

---

## Deployment

Aplikasi produksi di-deploy secara otomatis dari branch `main` menggunakan **Docker** (`Dockerfile` & `docker/entrypoint.sh`) ke **Railway Cloud Platform**:
* Startup kontainer (`docker/entrypoint.sh`) membersihkan cache build lama (`config:clear`, `route:clear`, `view:clear`), menjalankan `php artisan migrate --force`, serta menjalankan `DatabaseSeeder` secara idempoten hanya ketika tabel `users` dan `courses` masih kosong (mencegah duplikasi data demo saat redeploy). Untuk deployment berbasis VPS standar, perintah caching produksi (`config:cache`, `route:cache`, `view:cache`, `event:cache`) dan `php artisan queue:restart` juga telah disiapkan pada skrip `deploy.sh`.
* `DocumentRoot` diarahkan langsung ke `/var/www/html/public` sehingga `.env`, `storage/logs/laravel.log`, dan berkas unggahan privat di `storage/app/private` tertutup dari akses publik.
* Langkah teknis lengkap, skrip `deploy.sh`, hasil audit `curl -I`, serta catatan *post-mortem* produksi tersedia di [`docs/deployment.md`](docs/deployment.md).

---

## Struktur dokumentasi

* [`docs/api.md`](docs/api.md) - Kontrak lengkap endpoint REST API v1, autentikasi Sanctum, contoh request/response, dan kode status HTTP
* [`docs/keamanan.md`](docs/keamanan.md) - Titik rawan IDOR, eskalasi hak akses, dan mekanisme mitigasinya (*Defense in Depth*)
* [`docs/performa.md`](docs/performa.md) - Pengukuran sebelum/sesudah optimisasi query, indeks komposit, dan strategi caching
* [`docs/deployment.md`](docs/deployment.md) - Arsitektur server produksi Railway, skrip deployment, audit keamanan HTTP, kendala produksi, dan uji mobile
* [`docs/debugging.md`](docs/debugging.md) - Studi kasus bug nyata sepanjang proyek beserta feature test pencegah regresinya
* [`docs/integrasi.md`](docs/integrasi.md) - Hasil uji alur penuh di server produksi beserta temuan dan perbaikannya
* [`docs/LaporanProyek.md`](docs/LaporanProyek.md) - Laporan Proyek Akhir lengkap (Bab 1 s.d. Bab 10, ERD, Refleksi, & Lampiran)
