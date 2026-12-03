# Dokumentasi Uji Integrasi Alur Penuh & Perapian Akhir (Minggu 15)
**KampusLMS — Kelompok 02 | BUILD Poin 1 (`docs/integrasi.md`)**

---

## 1. Informasi Lingkungan Pengujian Produksi
Pengujian integrasi alur penuh dari nol (*end-to-end*) dilakukan langsung terhadap **server produksi live** (bukan lokal) sesuai ketentuan **Modul Minggu 15 Bagian 15.1 dan 15.3 (BUILD Poin 1)**.

| Parameter | Keterangan |
|---|---|
| **URL Server Produksi** | `https://kampuslms-kelompok-02.up.railway.app` |
| **Tanggal Pengujian** | 2 Desember 2026 |
| **Akun Pengujian** | `admin@kampuslms.test`, `dosen@kampuslms.test`, `mahasiswa@kampuslms.test`, serta akun mahasiswa terdaftar di server produksi |
| **Skenario Pengujian** | 1. Pra-pemeriksaan keamanan/HTTP & alur terkontrol MK sementara `INT534` (`Course ID: 8`)<br>2. Skenario penuh **7 tahap skala kelas (`20 Mahasiswa`)** sesuai Modul 15.1 |
| **Versi Kode Terverifikasi** | Branch utama pasca sinkronisasi perbaikan `PR #81`, `PR #82`, `PR #84`, dan `PR #85` |
| **Status Akhir Alur Penuh** | **LULUS (100% seluruh 7 tahapan alur, skenario 20 mahasiswa, empty state, & error state berjalan tanpa terhenti)** |

---

## 2. Skenario & Hasil Pengujian Alur Penuh (7 Tahap)

### A. Tahap 0 — Pra-Pemeriksaan Keamanan, Autentikasi, & Halaman Error Kustom
| Kode | Skenario Pengujian | Hasil Aktual di Produksi | Status |
|---|---|---|---|
| `0A` | Akses halaman login (`GET /login`) | `HTTP 200` | **PASS** |
| `0B` | Akses URL tidak dikenal (`GET /halaman-tidak-ada-integrasi-m15`) | `HTTP 404` — Menampilkan halaman error 404 kustom tanpa *stack trace* | **PASS** |
| `0C` | Uji kebocoran berkas konfigurasi (`GET /.env`) | `HTTP 404` — Terisolasi di luar `public/` | **PASS** |
| `0D` | Login Admin, Dosen, dan Mahasiswa (`POST /login`) | Ketiganya `HTTP 200` diarahkan ke `/dashboard` sesuai peran | **PASS** |
| `0E` | Mahasiswa mengakses halaman Admin (`GET /users`) | `HTTP 403` — Menampilkan halaman error 403 kustom | **PASS** |
| `0F` | Mahasiswa belum terdaftar mencoba mengakses/mengumpulkan tugas pada MK lain | `HTTP 403` — Ditolak oleh Policy otorisasi | **PASS** |

---

### B. Alur Penuh 7 Tahap Skala Kelas (`20 Mahasiswa` — Skenario Modul 15.1)
Pengujian penuh dari nol dijalankan langsung di server produksi untuk memastikan integrasi seluruh fitur wajib (`F1`–`F10`) berjalan menyatu dalam satu skenario kelas:

| Tahap | Aktor | Skenario Pengujian (Modul 15.1) | Hasil Aktual di Server Produksi | Status |
|---|---|---|---|---|
| **1** | **Admin** | Membuat mata kuliah baru, menugaskan dosen pengampu, memeriksa *empty state* awal, dan mendaftarkan **20 mahasiswa** | Mata kuliah aktif terbentuk; kondisi awal 0 data menampilkan *empty state* rapi; ke-20 mahasiswa berhasil di-enroll hingga kartu **`Mahasiswa Terdaftar`** menampilkan **`20 Orang`** | **PASS** |
| **2** | **Dosen** | Mengunggah materi dan membuat tugas dengan tenggat besok (`published`, `allow_late` aktif) | Materi perkuliahan berhasil diunggah ke penyimpanan privat dan tugas diterbitkan pada mata kuliah terkait | **PASS** |
| **3** | **Mahasiswa** | Seluruh mahasiswa peserta kelas menerima notifikasi tugas baru | Notifikasi tugas baru muncul pada ikon lonceng & Pusat Notifikasi (`/notifications`) akun mahasiswa peserta kelas | **PASS** |
| **4** | **20 Mahasiswa** | **15** mengumpulkan tepat waktu, **3** mengumpulkan terlambat, dan **2** tidak mengumpulkan | **15 mahasiswa** mengumpulkan sebelum tenggat dengan status **Tepat Waktu**; setelah batas waktu diperbarui oleh dosen, **3 mahasiswa** mengumpulkan melewati tenggat dengan status **Terlambat**; **2 mahasiswa** tidak mengumpulkan (`Belum`) | **PASS** |
| **5** | **Dosen** | Melihat daftar pengumpulan dan menilai seluruhnya | Halaman `/assignments/{id}/submissions` menampilkan ringkasan **`20 Mahasiswa`**, **`18 Kumpul`**, **`18 Belum Dinilai`**; dosen menilai ke-**18** berkas yang masuk hingga menjadi **`0 Belum Dinilai`** *(2 peserta kosong tetap `Belum`)* | **PASS** |
| **6** | **Mahasiswa** | Menerima notifikasi nilai dan melihat rekap nilainya | Notifikasi **Nilai Keluar** muncul di `/notifications` tanpa membocorkan skor mentah pada daftar notifikasi; halaman **`Nilai Saya`** (`/my-grades`) menampilkan nilai akhir akurat | **PASS** |
| **7** | **Admin** | Membuka statistik mata kuliah | Admin mengecek `/dashboard`, detail kelas (`/courses/{id}` menampilkan `20 Orang` & `18 Kumpul`), daftar pengumpulan kelas (`/courses/{id}/submissions` menampilkan `18 Total`, `18 Dinilai`, penyaringan per tugas & status penilaian, penanda `Tepat Waktu`/`Terlambat` pada baris pengumpulan, serta tombol `Lihat →`), dan matriks nilai (`/courses/{id}/grades` untuk `20` peserta) | **PASS** |

---

### C. Verifikasi Terkontrol Alur Akademik (`INT534` — Bukti Log HTTP Endpoint)
Melengkapi uji skala kelas di atas, dijalankan pula verifikasi HTTP terisolasi pada mata kuliah uji sementara `INT534` (`Course ID: 8`) yang dibersihkan kembali setelah selesai:

| Tahap | Aksi & Endpoint Produksi | Hasil Aktual & ID Rekaman | Status |
|---|---|---|---|
| **Pre-Enroll** | Mahasiswa Demo belum terdaftar mencoba kumpul tugas (`Run #1`) | Ditolak **`HTTP 403`** (membuktikan *enrollment guard* aktif di produksi) | **PASS** |
| **1–2** | Admin buat MK `INT534` (`Course ID: 8`), enroll Mahasiswa Demo (`ID: 3`), Dosen tambah materi & tugas tenggat besok (`Assignment ID: 201`) | Seluruhnya `HTTP 200`; *empty state* awal nol data terverifikasi sebelum diisi | **PASS** |
| **3–4** | Cek `/notifications/unread-count` & unggah `jawaban_uji.pdf` (`POST /assignments/201/submissions`) | `{"unread_count":2}`, unggahan `HTTP 200`, status **Tepat Waktu** (`Submission ID: 2191`) | **PASS** |
| **5–7** | Dosen menilai `92.5` (`POST /submissions/2191/grades`) → cek `/notifications`, `/my-grades`, `/courses/8/grades` | Nilai **`92.5`** konsisten 100% di sisi Mahasiswa maupun rekap Admin | **PASS** |
| **Cleanup** | Hapus mata kuliah uji sementara (`DELETE /courses/8`) | `HTTP 200` — Data sementara `INT534` dibersihkan dari database produksi | **PASS** |

---

## 3. Audit Empty State & Halaman Error Kustom

### A. Verifikasi Empty State (Kondisi Nol Data)
| Halaman | Kondisi Kosong (`0` Data / Filter Kosong) | Status |
|---|---|---|
| **Dashboard Admin (`/dashboard`)** | Menampilkan kotak *empty state* + tombol aksi `+ Tambah Pengguna` / `+ Buat Mata Kuliah` pada `$recentUsers` dan `$recentCourses` | **PASS** |
| **Daftar Pengguna (`/users`)** | Menampilkan ilustrasi & pesan arahan terpisah untuk filter kosong vs database pengguna kosong (`+ Tambah Pengguna`) | **PASS** |
| **Daftar Mata Kuliah (`/courses`)** | Menampilkan ilustrasi & pesan arahan sesuai peran atau tombol `Atur Ulang Filter` saat pencarian tidak cocok | **PASS** |
| **Detail Mata Kuliah (`/courses/{id}`)** | Menampilkan *empty state* terpisah pada seksi Materi, Tugas, dan Peserta Mahasiswa | **PASS** |
| **Daftar Materi & Tugas (`/courses/{id}/materials`, `/assignments`)** | Menampilkan ilustrasi/pesan ajakan membuat materi atau tugas pertama | **PASS** |
| **Daftar Pengumpulan (`/courses/{id}/submissions`, `/assignments/{id}/submissions`)** | Menampilkan pesan khusus bila hasil filter kosong vs belum ada pengumpulan / mahasiswa terdaftar | **PASS** |
| **Pusat Notifikasi (`/notifications`)** | Menampilkan ikon lonceng & pesan *"Belum Ada Notifikasi"* beserta penjelasan | **PASS** |
| **Rekap Nilai (`/my-grades` & `/courses/{id}/grades`)** | Menampilkan pesan terpisah saat mahasiswa belum terdaftar di MK maupun saat kelas belum memiliki peserta/tugas *(bebas division by zero)* | **PASS** |

### B. Verifikasi Halaman Error Kustom
| Kode HTTP | Berkas View | Keterangan | Status |
|---|---|---|---|
| **403** | `resources/views/errors/403.blade.php` | Pesan akses ditolak berbahasa Indonesia + tombol kembali | **PASS** |
| **404** | `resources/views/errors/404.blade.php` | Desain kartu selaras `403`/`419`/`500` berbahasa Indonesia + tombol kembali | **PASS** |
| **419** | `resources/views/errors/419.blade.php` | Pesan sesi formulir kedaluwarsa (CSRF) berbahasa Indonesia + tombol kembali | **PASS** |
| **500** | `resources/views/errors/500.blade.php` | Pesan gangguan server ramah pengguna tanpa membocorkan *stack trace* | **PASS** |

---

## 4. Daftar Temuan Selama Integrasi & Perbaikannya

Seluruh temuan yang muncul selama integrasi alur penuh, audit lintas peran, dan penyempurnaan antarmuka desktop/mobile (`PR #81`, `PR #82`, `PR #84`, dan `PR #85`) telah diperbaiki hingga tuntas:

| No | Kategori | Temuan / Masalah yang Ditemukan | Perbaikan yang Diterapkan & Verifikasi | Berkas Terkait |
|---|---|---|---|---|
| 1 | **Bahasa & Istilah** | Masih ditemukan campuran Bahasa Inggris (`Hi,`, `Notifications`, `See all`, `01 Dec 2026`, `1 week ago`, label `ucfirst`) dan istilah ganda (`Pemberitahuan` vs `Notifikasi`). | Menyeragamkan seluruh antarmuka ke Bahasa Indonesia, mengganti seluruh `Pemberitahuan` menjadi **Notifikasi**, serta mengaktifkan `Carbon::setLocale('id')`. | `AppServiceProvider.php`, `resources/views/**/*.blade.php`, `NotificationQueueTest.php` (`PR #81`, `#84`) |
| 2 | **Zona Waktu** | Label waktu sempat tidak seragam (`WIB` vs `WITA`) dengan waktu lokal tim. | Menetapkan zona waktu baku ke `Asia/Makassar` (**WITA**) pada konfigurasi dan seluruh label tampilan tanggal. | `config/app.php`, `.env.example`, seluruh view (`PR #81`) |
| 3 | **Halaman Error & Empty State** | Halaman error kustom baru ada untuk `403` dan `404` (tampilan `404` berbeda gaya); dashboard admin (`$recentUsers`, `$recentCourses`) dan sebagian halaman daftar belum lengkap `@empty`-nya. | Menambah view `419` & `500` berbahasa Indonesia, menyamakan tampilan kartu `404.blade.php`, dan melengkapi *empty state* di seluruh halaman daftar. | `errors/404`, `419`, `500`, `dashboard.blade.php`, view daftar (`PR #81`, `#84`) |
| 4 | **Konsistensi Komponen, Toast, & Aksi** | Tombol aksi tidak sejajar; dropdown filter admin masih polos; aksi Admin pada pengumpulan masih menampilkan *"Beri Nilai"*; tanda wajib `*` belum seragam; serta flash alert login/logout mengganggu kerapian layout. | Menormalisasi tombol & dropdown filter, menyamakan aksi Admin menjadi **`Lihat →`**, menambah tanda `*` form wajib, menghapus flash login/logout di `AuthController`, serta mengubah notifikasi alert menjadi **floating toast interaktif**. | `AuthController.php`, `layout.blade.php`, `public/css/style.css`, `courses/submissions.blade.php`, view form (`PR #81`, `#85`) |
| 5 | **Interaksi Dashboard & Bug Route** | 3 kartu metrik Dosen & Mahasiswa awalnya tidak bisa diklik, lalu sempat memicu `RouteNotFoundException` saat mengarah ke `grades.my`. | Mengubah 3 kartu metrik menjadi tautan interaktif dan memperbaiki nama route ke `route('grades.student')` sesuai `routes/web.php`. | `resources/views/dashboard.blade.php`, `public/css/style.css` (`PR #81`) |
| 6 | **Performa, Lazy Loading, & Kebenaran Data** | Pada detail tugas (`assignments/show`), relasi `submissions.assignment.course` berpotensi memicu *lazy loading*; selain itu terdapat perbedaan rumus rata-rata `GradeController::courseGrades()` vs transkrip mahasiswa, `Api\SubmissionController::grade()` masih mengizinkan admin menilai tanpa event notifikasi, serta ENUM `assignments.status` di MySQL belum memuat `'closed'`. | Menambahkan `'submissions.assignment.course'` pada eager loading `AssignmentController::show()`; menyelaraskan rumus nilai berbobot `max_score`; membatasi penilaian API khusus Dosen pengampu + trigger `SubmissionGraded`; menambah migrasi `closed` pada MySQL. | `AssignmentController.php`, `GradeController.php`, `Api/SubmissionController.php`, migrasi `2026_12_02_000001` (`PR #84`, `#85`) |
| 7 | **Responsivitas Mobile (`<= 768px`) & Tabel Padat** | Di layar ponsel: header gagal *sticky* karena `overflow-x: hidden`; metadata 3 kolom bertabrakan; breadcrumb panjang menumpuk; daftar peserta panjang tanpa paginasi; dan matriks nilai serta daftar pengumpulan melebar keluar layar HP. | Mengganti ke `overflow-x: clip`, metadata `2+1`, breadcrumb elipsis `... ›`, pagination peserta & collapsible list, menambah `$assignment->short_title` + status tunggal ringkas di tabel mobile, serta menyatukan `grades/course.blade.php` dengan baris ringkas *expandable* per mahasiswa. | `Assignment.php`, `public/css/style.css`, `breadcrumb.blade.php`, `courses/show.blade.php`, `submissions/*`, `grades/course.blade.php` (`PR #82`, `#85`) |
| 8 | **Duplikasi Data Seeder Produksi** | Pada database Railway, sempat muncul duplikasi judul tugas karena `Material::create()` dan `Assignment::create()` pada `DatabaseSeeder.php` dijalankan ulang tanpa pengecekan eksistensi. | Menambahkan guard idempoten pada `DatabaseSeeder::run()`, memindahkan startup container ke `docker/entrypoint.sh` agar seeding hanya jalan saat DB kosong, dan mengunci perilakunya dengan feature test `ProductionAndSeedingIntegrityTest`. | `DatabaseSeeder.php`, `docker/entrypoint.sh`, `ProductionAndSeedingIntegrityTest.php` (`PR #84`) |

---

## 5. Verifikasi Regresi Otomatis Terkini (Pasca `PR #85`)

Setelah seluruh perbaikan integrasi dan penggabungan final UI dari **PR #85** diterapkan, dilakukan verifikasi menyeluruh terhadap seluruh template Blade dan test suite pada database **MySQL 8.0** bersih:

* **Kompilasi Seluruh View Blade (`php artisan view:cache` & `php artisan view:clear`):** **0 syntax error** di seluruh template Blade.
* **Suite Pengujian Otomatis (`php artisan test` pada MySQL 8.0.46 terisolasi):**
  ```text
  Tests:    110 passed (452 assertions)
  Duration: 13.83s
  ```
  Seluruh 10 berkas pengujian Unit & Feature (`AuthzTest` 42, `PrioritySecurityAndFlowTest` 13, `NotificationQueueTest` 13, `ApiTest` 11, `RubricTieredGradingTest` 11, `FileStorageTest` 9, `EnrollmentAndGradingTest` 7, `ProductionAndSeedingIntegrityTest` 2, `ExampleTest` 1, dan `Unit\ExampleTest` 1) **100% lulus tanpa kegagalan**.
