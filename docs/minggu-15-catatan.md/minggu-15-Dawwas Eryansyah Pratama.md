# Catatan Praktikum Minggu 15: Integrasi Proyek dan Perapian Akhir

**Nama:** Dawwas Eryansyah Pratama  
**NIM:** 10241019  
**Kelompok:** Kelompok 02 — KampusLMS  
**Peran Utama Proyek:** Manajemen Tugas (`Assignments`), Pengumpulan & Penilaian (`Submissions` & `Grades`), Rekap Nilai & Transkrip, Halaman Error Kustom (`419`/`500`), Konsistensi Bahasa/WITA & Responsivitas Mobile, Uji Integrasi Produksi (`docs/integrasi.md`), & Penyusunan Laporan Proyek (`docs/LaporanProyek.md`)

---

## Bagian READ: Membaca & Memahami Kode Anggota Lain (45 Menit)

Sesuai aturan Minggu 15 (`15.3 READ`), setiap anggota kelompok wajib memahami alur kode fitur yang **bukan** ia tulis sendiri sebagai persiapan **Checkpoint Minggu 15 (poin 4)** dan **Interview Individu UAS (Minggu 16)**. Karena bagian yang saya tulis berfokus pada `AssignmentController`, `SubmissionController`, `GradeController`, UI/Mobile UX, serta uji integrasi, pada sesi READ ini saya mempelajari fitur karya anggota kelompok lain yang terhubung langsung dengan modul saya.

---

### 1. Fitur Utama yang Dipelajari: Fitur Diferensiasi — Rubrik Penilaian Bertingkat
* **Penulis Asli Kode:** **Armansyah** *(backend, migrasi, model, controller, `RubricPolicy`, & feature test)* dan **Bella Alviana** *(penyesuaian antarmuka Blade & tampilan mobile)*.
* **Fungsi Fitur:** Menyediakan rubrik penilaian per tugas yang terdiri atas kriteria berbobot (total bobot seluruh kriteria wajib tepat `100%`) dan tingkatan performa (`score_percentage` `0–100%`), menghitung nilai otomatis saat dosen menilai submission, serta mengunci rubrik begitu sudah dipakai menilai.

#### A. Alur File yang Dilewati Request
1. **Skema 4 Tabel Baru (`database/migrations/2026_11_18_000001_create_rubrics_and_criteria_tables.php`):**
   * Menambah 4 tabel di luar 8 tabel inti wajib spesifikasi Bagian 4:
     - `rubrics`: berelasi *one-to-one* dengan `assignments` (`assignment_id` `unique` + `cascadeOnDelete`).
     - `rubric_criteria`: kriteria penilaian dalam rubrik beserta kolom `weight` (`decimal(5, 2)`) dan `order`.
     - `rubric_levels`: tingkatan performa tiap kriteria beserta kolom `score_percentage` (`decimal(5, 2)`) dan `order`.
     - `rubric_assessments`: mencatat pilihan level (`rubric_level_id` nullable + `nullOnDelete`), `score_awarded` (`decimal(8, 2)`), dan `feedback` per kriteria untuk tiap submission, dikunci dengan `unique(['submission_id', 'rubric_criterion_id'], 'sub_criterion_unique')`.
2. **Routing (`routes/web.php` baris `77–80`):**
   * `GET /assignments/{assignment}/rubric` → `RubricController@manage` (`assignments.rubric.manage`)
   * `POST /assignments/{assignment}/rubric` → `RubricController@store` (`assignments.rubric.store`)
   * `DELETE /assignments/{assignment}/rubric` → `RubricController@destroy` (`assignments.rubric.destroy`)
3. **Otorisasi (`app/Policies/RubricPolicy.php`):**
   * `view()` (baris `15–41`): mengizinkan `admin`, `dosen` pengampu mata kuliah terkait, serta `mahasiswa` yang terdaftar pada kelas jika `$assignment->status !== 'draft'`.
   * `manage()` (baris `47–58`) & `delete()` (baris `63–71`): membatasi pengelolaan dan penghapusan rubrik hanya untuk `admin` atau `dosen` pengampu mata kuliah terkait.
4. **Pengelolaan & Penguncian Integritas (`app/Http/Controllers/RubricController.php` & `app/Models/Rubric.php`):**
   * `manage()` (baris `20–77`): memanggil `Gate::authorize('manage', [Rubric::class, $assignment])`, memuat `$assignment->rubric()->with(['criteria.levels'])->first()`, dan menyiapkan template default 2 kriteria (`50%` + `50%`) dengan 4 level (`100%`, `80%`, `60%`, `40%`) bila rubrik belum dibuat.
   * `store()` (baris `82–196`):
     - Mengecek `$existingRubric->isAssessed()` (baris `87–90`), memanggil `Rubric::isAssessed()` (`app/Models/Rubric.php` baris `57–65`) untuk memastikan rubrik yang sudah pernah dipakai menilai di `rubric_assessments` tidak dapat diubah.
     - Memvalidasi total bobot kriteria wajib tepat `100%` (`abs($totalWeight - 100.0) > 0.05`, baris `115–120`).
     - Memverifikasi `id` kriteria dan level terhadap `$existingCriteriaIds` dan `$existingLevelIds` milik rubrik target (baris `132–163`) sebelum `updateOrCreate()` di dalam `DB::transaction()`, lalu menghapus kriteria/level yang dibuang di form.
   * `destroy()` (baris `201–219`): memanggil `Gate::authorize('delete', $rubric)` dan menolak penghapusan bila `$rubric->isAssessed()` bernilai `true` (baris `210–213`).
5. **Integrasi Hitung Nilai ke Pengumpulan Tugas (`app/Models/RubricCriterion.php` & `app/Http/Controllers/SubmissionController.php`):**
   * Rumus di model `RubricCriterion::calculateScore()` (`app/Models/RubricCriterion.php` baris `59–66`):
     `round(((float) $this->weight / 100.0) * ($percentage / 100.0) * $maxScore, 2)`
   * Saat dosen menilai pada `SubmissionController::grade()` (`app/Http/Controllers/SubmissionController.php` baris `280–382`, jalur rubrik baris `288–361`), jika tugas memiliki rubrik dan input `rubric_levels` dikirim, tiap kriteria dihitung memakai `calculateScore()`, dijumlahkan (maksimal `$maxScore` pada baris `324`), lalu disimpan atomik via `RubricAssessment::upsert(...)` dan `$submission->grade()->updateOrCreate(...)` di dalam `DB::transaction()`, sebelum memicu `event(new SubmissionGraded($submission))` (baris `357`).
   * Saat nilai dihapus lewat `SubmissionController::destroyGrade()` (baris `387–404`), `rubricAssessments()` ikut dihapus bersama `grade` di dalam transaksi (baris `397–400`) sehingga rubrik dapat kembali diedit jika diperlukan.

#### B. Ringkasan 1 Menit (Untuk Checkpoint 15 Poin 4)
> *"Fitur Rubrik Penilaian Bertingkat ini ditulis oleh Armansyah dan disesuaikan tampilannya oleh Bella. Di `RubricController`, dosen pengampu dapat menyusun beberapa kriteria berbobot yang totalnya divalidasi tepat 100% beserta tingkatan skornya melalui 4 tabel baru di luar skema inti. Saat dosen menilai jawaban mahasiswa pada `SubmissionController::grade()`, skor tiap kriteria dihitung terpusat di model `RubricCriterion::calculateScore()` dan disimpan secara atomik ke `rubric_assessments` dan `grades` dalam satu `DB::transaction`, lalu memicu `SubmissionGraded`. Demi menjaga integritas nilai yang sudah terbit, `Rubric::isAssessed()` otomatis mengunci rubrik dari pengeditan maupun penghapusan selama masih ada riwayat penilaian."*

---

### 2. Fitur Kedua yang Dipelajari: REST API v1 (Sanctum) & Autentikasi Web
* **Penulis Asli Kode:** **Chiko Dhiva Pramana** (`routes/api.php`, `bootstrap/app.php`, `app/Http/Controllers/Api/*`, dan `app/Http/Controllers/AuthController.php`).
* **Hal Penting yang Dipahami:**
  1. **Keamanan Login Web (`AuthController.php`):**
     * Menggunakan `RateLimiter::tooManyAttempts($throttleKey, 5)` (baris `39–47`) untuk mencegah *brute force*, pesan error seragam `'Email atau password yang Anda masukkan salah.'` (baris `65`) untuk mencegah *user enumeration*, serta `$request->session()->regenerate()` (baris `56`) pasca login dan `invalidate()` + `regenerateToken()` saat logout (baris `76–77`) untuk mencegah *session fixation*.
     * Registrasi pengguna dipusatkan pada `/register` khusus Admin (`Gate::authorize('create', User::class)`, baris `87` & `97`) dengan pengisian `$user->role` secara eksplisit di luar `$fillable` (`User.php` baris `25–30`).
  2. **Kontrak REST API v1 & Exception JSON (`routes/api.php` & `bootstrap/app.php`):**
     * `routes/api.php` (baris `20–53`) mendefinisikan endpoint publik `/api/v1/auth/login` (`throttle:5,1`, diberi nama `'api.v1.login'`) dan grup rute terotentikasi `['auth:sanctum', 'throttle:60,1']`.
     * `bootstrap/app.php` (baris `27–46`) mengembalikan `null` pada `redirectGuestsTo` untuk `api/*` dan menangkap `AuthenticationException` menjadi HTTP `401` `{ "message": "Unauthenticated." }` agar klien API tidak di-redirect ke HTML `/login`.
     * `Api\CourseController` (`app/Http/Controllers/Api/CourseController.php` baris `21–109`) menerapkan *query scoping* sesuai peran, `withCount(['materials', 'assignments', 'students'])`, dan menyaring tugas mahasiswa dengan `where('status', '!=', 'draft')` agar tugas `published` dan `closed` tetap terlihat sementara `draft` tersembunyi.
     * `Api\SubmissionController::grade()` (`app/Http/Controllers/Api/SubmissionController.php` baris `42–83`) hanya mengizinkan `dosen` pengampu kelas terkait (`admin` ditolak `403`, seragam dengan `GradePolicy`), mengembalikan HTTP `201` saat nilai baru dan `200` saat update, serta memicu `event(new SubmissionGraded($submission))`.

---

### 3. Fitur Ketiga yang Dibaca & Materi yang Dijelaskan ke Pasangan
* **Membaca Fitur Materi Privat (`app/Http/Controllers/MaterialController.php`):** ditulis oleh **Bella Alviana**, menyimpan berkas ke disk privat `'local'` (`storage/app/private/materials/{course_id}`, baris `79`), mendukung tipe `file`, `link`, dan `text`, memvalidasi unduhan lewat `MaterialPolicy`, serta memakai trait terpusat `ValidatesUploadedFiles` (`store()` baris `46` dan `update()` baris `127`).
* **Materi yang Saya Jelaskan ke Rekan Kelompok:** saya mempresentasikan alur `SubmissionController`, `GradeController::courseGrades()` dan `studentGrades()`, pembatasan akses `/my-grades` dengan middleware `role:mahasiswa`, proteksi `destroyGrade()` sebelum `if ($submission->grade)`, serta penataan tampilan responsif mobile pada halaman detail mata kuliah, dashboard, dan rekap nilai kelas.
* **Temuan / Pertanyaan READ yang Ditemukan & Status Penindaklanjutannya:**
  1. Ditemukan perbedaan cara hitung nilai akhir pada `GradeController::courseGrades()` (rata-rata aritmetika skor mentah) dibanding `grades/student.blade.php` (`($totalAchievedScore / $totalMaxPossibleScore) * 100`) bila tugas memiliki `max_score` bukan `100` → **Terjawab & diselaraskan** pada `PR #84` (`8b5c877`).
  2. Ditemukan inkonsistensi bahasa/istilah antarmuka (`Hi,`, `Notifications`, `01 Dec 2026`, `Pemberitahuan` vs `Notifikasi`), ketidaksamaan zona waktu (`WIB` vs `WITA`), serta halaman error `419` & `500` yang belum memiliki view kustom Bahasa Indonesia → **Terjawab & diselesaikan** pada tahap FIX (`PR #81` & `PR #84`).
  3. Di layar ponsel (`<= 768px`), header gagal *sticky*, breadcrumb menumpuk, daftar peserta kelas dan rekap nilai dosen tidak nyaman dibaca di HP → **Terjawab & dirapikan** pada `PR #82` dan `PR #85`.
  4. Pada tampilan *Nilai Saya* di produksi Railway, tampak judul tugas ganda yang setelah ditelusuri berakar dari `DatabaseSeeder.php` yang belum idempoten saat dijalankan ulang → **Terjawab & ditutup** via guard idempoten `DatabaseSeeder.php` + `docker/entrypoint.sh` (`e1c69d8` & `bd5029c`). *(Seluruh pertanyaan READ sudah terjawab tuntas sebelum finalisasi cabang `dawwas`.)*

---

## Bagian BREAK: Uji Ketahanan Aplikasi (40 Menit)

Sesuai tabel **8 uji ketahanan (Minggu 15.3)**, dilakukan pengamatan kondisi ekstrem dan batas langsung terhadap aplikasi serta server produksi (`https://kampuslms-kelompok-02.up.railway.app`):

| # | Kondisi Uji yang Dicoba | Hasil Pengamatan di Proyek & Produksi |
| :-: | :--- | :--- |
| 1 | **Kondisi data kosong (`0` data / MK baru tanpa isi)** | Pada pengujian produksi mata kuliah sementara `INT534` (`Course ID: 8`), bagian Materi, Tugas, dan Peserta langsung menampilkan pesan *empty state* yang jelas. Pada audit daftar lain (*Prompt Pack B*), ditemukan dashboard admin (`$recentUsers`, `$recentCourses`) dan beberapa daftar belum punya `@empty` + tombol aksi cepat sebelum dilengkapi pada `01838e9`. |
| 2 | **Mata kuliah tanpa mahasiswa → buka Rekap Nilai (`/courses/{id}/grades`)** | Tidak terjadi *division by zero*. `GradeController::courseGrades()` menjaga penghitungan bila belum ada data dinilai dan `grades/course.blade.php` menampilkan *empty state* terpisah untuk kondisi 0 mahasiswa maupun 0 tugas. |
| 3 | **Tugas dengan tenggat lewat (`due_at` kemarin) & status `allow_late`** | Pengumpulan setelah `due_at` saat `allow_late = true` konsisten tercatat sebagai `is_late = true` (**Terlambat**) berdasarkan waktu server `Asia/Makassar`; bila `allow_late = false` (atau status `closed`), pengumpulan ditolak (`FileStorageTest`). |
| 4 | **Judul / breadcrumb panjang & teks berderet** | Pada layar sempit, breadcrumb panjang sempat menumpuk ke bawah sebelum diringkas menjadi elipsis `... ›` di mobile dan ditata ulang tata letaknya. |
| 5 | **Membuka seluruh halaman di layar ponsel (`<= 768px`)** | Teridentifikasi 5 kendala UI mobile saat BREAK: header tidak *sticky* akibat `overflow-x: hidden` di container pembungkus; 3 kartu metadata bertabrakan; daftar 200+ peserta kelas belum terpaginasi; daftar kartu dashboard terlalu panjang; dan tabel matriks rekap nilai dosen melebar keluar layar HP. |
| 6 | **Akses `/dashboard` tanpa login, `/.env`, & rute lintas peran di produksi** | Akses tanpa login di-redirect ke `/login` (`302`); akses `/.env` dan URL acak di produksi mengembalikan `404 Not Found`; mahasiswa mencoba buka `/users` ditolak dengan halaman `403` kustom; dan mahasiswa yang belum terdaftar pada `INT534` (`Run #1` di `docs/integrasi.md`) ditolak `403` saat submit. |
| 7 | **Konsistensi `APP_TIMEZONE` dan format tanggal (`Carbon`)** | Tanggal di beberapa tampilan sempat tampil bervariasi (`WIB`/`WITA`) dan singkatan bulan/waktu relatif masih berbahasa Inggris (`Dec`, `1 week ago`) sebelum distandarkan ke `Asia/Makassar` (**WITA**) dan `Carbon::setLocale('id')`. |
| 8 | **Queue asinkron tidak berjalan saat pengumpulan/penilaian** | Karena notifikasi memakai `ShouldQueue` pada database queue (`jobs`), aplikasi utama tetap menyimpan pengumpulan/nilai dan kembali normal ke pengguna tanpa error HTTP 500; notifikasi hanya masuk tabel `jobs` menunggu worker. |

---

## Bagian FIX: Perbaikan Temuan Sendiri

Mengikuti urutan prioritas **keamanan → kebenaran → empty state → konsistensi → kerapian**, berikut perbaikan yang saya kerjakan langsung pada tahap FIX (beserta koordinasi finalisasi dengan tim):

1. **Penambahan Halaman Error Kustom `419` & `500` (`commit 07bf912`):**
   * Membuat `resources/views/errors/419.blade.php` dan `resources/views/errors/500.blade.php` berbahasa Indonesia dengan desain selaras komponen `<x-layout>` dan tautan kembali yang aman tanpa membocorkan *stack trace*.
2. **Standarisasi Zona Waktu WITA & Locale Indonesia (`commit d253376`):**
   * Mengatur `'timezone' => env('APP_TIMEZONE', 'Asia/Makassar')`, `'locale' => 'id'`, `'fallback_locale' => 'id'`, dan `'faker_locale' => 'id_ID'` di `config/app.php` serta `.env.example`, lalu memanggil `Carbon::setLocale('id')` pada `AppServiceProvider::boot()`.
3. **Penyeragaman Istilah, Bahasa Indonesia, & Komponen Antarmuka (`commits d13e029, 27e5258, dafc68b, b271104, 62a60c2, 91d9b3b, 62f9f5b`):**
   * Menyeragamkan istilah *"Pemberitahuan"* menjadi **"Notifikasi"** pada `notification-bell.blade.php` dan `notifications/index.blade.php`, sekaligus menyesuaikan assertion di `tests/Feature/NotificationQueueTest.php`.
   * Membersihkan kotak latar/garis pada header di `layout.blade.php` & `public/css/style.css`, menyamakan tinggi & perataan tombol aksi `.btn-open-class`, menghapus ikon timbangan rubrik yang mengganggu tampilan, menyeragamkan dropdown filter peran di Admin dengan `.filter-select-modern`, mengubah label aksi Admin pada daftar submission menjadi `Lihat →`, menonaktifkan toggle peserta yang redundan khusus Dosen/Admin di `courses/show.blade.php`, dan menambahkan tanda wajib `*` di formulir auth, mata kuliah, materi, tugas, submission, dan pengguna.
   * Mengaktifkan 3 kartu metrik di Dashboard Dosen & Mahasiswa sebagai tautan interaktif serta memperbaiki tautan kartu *Tugas Terkumpul* dari `route('grades.my')` (`RouteNotFoundException`) menjadi `route('grades.student')`.
4. **Optimisasi Responsivitas Mobile `<= 768px` (`commits 3dad4cd, 55259e0, 68e5668, 4b896c3, 366aeca`):**
   * `public/css/style.css`: mengganti `overflow-x: hidden` menjadi `overflow-x: clip` agar *sticky header* tetap berfungsi saat scroll, menata ulang grid metadata `2 kolom atas + 1 penuh bawah`, serta menyesuaikan skala tipografi dan spasi di layar ponsel tanpa mengubah tampilan desktop.
   * `resources/views/components/breadcrumb.blade.php`: meringkas breadcrumb panjang di layar ponsel menjadi elipsis `... ›`.
   * `resources/views/courses/show.blade.php`: menambahkan paginasi sisi klien 10 peserta/halaman dan kontrol *collapsible* per seksi (Materi, Tugas, Peserta).
   * `resources/views/dashboard.blade.php`: membuat bagian daftar kartu dashboard bersifat *collapsible* di mobile.
   * `resources/views/grades/course.blade.php`: menambahkan tampilan *accordion* ringkas (No, Nama, NIM, Rata-rata → ketuk untuk rincian tiap tugas) agar dosen tetap nyaman membaca rekap nilai di ponsel.
5. **Sinkronisasi Penutupan Temuan Tambahan Bersama Tim (`PR #84` / Chiko):**
   * Temuan saya dan hasil audit Prompt Pack A/B turut ditutup pada merge `PR #84`: penyelarasan rumus nilai berbobot `max_score` di `GradeController::courseGrades()`, pembatasan `Api\SubmissionController::grade()` khusus dosen + trigger notifikasi, migrasi enum `closed`, guard idempoten `DatabaseSeeder.php`, *empty state* dashboard admin, penyelarasan `404.blade.php`, pembersihan rute registrasi/view mati, dan `./vendor/bin/pint`.

---

## Bagian BUILD & Recap Aktivitas Dawwas Minggu 15

### A. Ringkasan Kontribusi Git Dawwas Selama Minggu 15 (`1–2 Desember 2026`)
Berikut rekapan seluruh commit yang saya kerjakan di cabang `dawwas` pada Minggu 15 (dan ter-merge ke `main` melalui **PR #81** dan **PR #82**):

| Tanggal | Hash | PR | Deskripsi Commit & Berkas Utama |
|---|---|---|---|
| 1 Des 2026 | `2a6b1a3` | PR #81 | `docs(minggu-14)`: memperbarui catatan checkpoint notifikasi (`minggu-14-Dawwas Eryansyah Pratama.md`) |
| 1 Des 2026 | `d253376` | PR #81 | `fix(config)`: mengatur zona waktu `Asia/Makassar` (WITA) & `Carbon::setLocale('id')` (`config/app.php`, `.env.example`, `AppServiceProvider.php`) |
| 1 Des 2026 | `07bf912` | PR #81 | `feat(ui)`: menambah halaman error kustom `419.blade.php` & `500.blade.php` berbahasa Indonesia |
| 1 Des 2026 | `d13e029` | PR #81 | `refactor(notifikasi)`: menyeragamkan istilah `Pemberitahuan` → `Notifikasi` & menyesuaikan `NotificationQueueTest.php` |
| 1 Des 2026 | `27e5258` | PR #81 | `style(layout)`: merapikan header polos, tombol aksi, dan efek hover metrik (`layout.blade.php`, `style.css`) |
| 1 Des 2026 | `dafc68b` | PR #81 | `feat(dashboard)`: mengaktifkan klik kartu metrik dosen & mahasiswa serta memperbaiki route `grades.student` (`dashboard.blade.php`) |
| 1 Des 2026 | `b271104` | PR #81 | `style(auth)`: menyeragamkan Bahasa Indonesia & tanda wajib pada 4 view autentikasi |
| 1 Des 2026 | `62a60c2` | PR #81 | `style(courses)`: menonaktifkan toggle peserta redundan untuk dosen/admin, menyamakan label WITA & aksi admin (`5` view `courses/*`) |
| 1 Des 2026 | `91d9b3b` | PR #81 | `style(materi-tugas)`: menghapus ikon timbangan rubrik, meratakan tombol, dan menambah tanda wajib (`8` view `assignments/*` & `materials/*`) |
| 1 Des 2026 | `62f9f5b` | PR #81 | `style(submissions-users)`: menyeragamkan dropdown filter peran, tombol `Lihat →` admin, dan tanda wajib (`5` view `submissions/*` & `users/*`) |
| 2 Des 2026 | `3dad4cd` | PR #82 | `style(mobile)`: menyesuaikan skala font, mengaktifkan sticky header (`overflow-x: clip`), merapikan grid metadata (`public/css/style.css`) |
| 2 Des 2026 | `55259e0` | PR #82 | `feat(ui)`: meringkas breadcrumb panjang dengan elipsis di mobile (`breadcrumb.blade.php`) |
| 2 Des 2026 | `68e5668` | PR #82 | `feat(courses)`: menambah pagination peserta 10/halaman & dropdown section di mobile (`courses/show.blade.php`) |
| 2 Des 2026 | `4b896c3` | PR #82 | `style(dashboard)`: menjadikan daftar kartu dashboard *collapsible* di mobile (`dashboard.blade.php`) |
| 2 Des 2026 | `366aeca` | PR #82 | `feat(grades)`: menambah tampilan *accordion* ringkas rekap nilai kelas dosen di mobile (`grades/course.blade.php`) |

### B. Artefak Dokumentasi & Pengujian yang Dikerjakan di Minggu 15
1. **Uji Integrasi Alur Penuh di Server Produksi (`docs/integrasi.md` — BUILD Poin 1):**
   * Menjalankan verifikasi langsung terhadap `https://kampuslms-kelompok-02.up.railway.app` (2 Desember 2026) meliputi: (a) **uji terkontrol endpoint HTTP** pada MK sementara `INT534` (`Course ID: 8`, `Assignment ID: 201`, `Submission ID: 2191`, nilai `92.5`, lalu pembersihan kembali `DELETE /courses/8`); dan (b) **uji skenario penuh 7 tahap skala kelas (`20 Mahasiswa`)** sesuai Modul 15.1 (15 tepat waktu, 3 terlambat, 2 tidak mengumpulkan, penilaian dosen hingga rekap nilai, notifikasi, dan pemantauan admin).
   * Mendokumentasikan seluruh 8 temuan integrasi + perbaikannya (`PR #81`, `#82`, `#84`, dan `#85`) hingga status akhir **LULUS**.
2. **Penyusunan & Penyelarasan Laporan Proyek Akhir (`docs/LaporanProyek.md` — BUILD Poin 8):**
   * Menyusun lengkap Bab 1 s.d. Bab 10 mengacu langsung pada kontrak modul (`01-spesifikasi-proyek-kampuslms.md` & `06-modul-minggu-13-16.md`) serta kondisi aktual codebase dan antarmuka terbaru pasca **`PR #85` (`982a345`)**.
   * Menyelaraskan dokumentasi frontend menjadi **Blade Templates + Custom CSS (`public/css/style.css`)**, menyesuaikan **Bab 3.1 ERD** persis dengan **8 tabel inti wajib Modul Bagian 4.1** (termasuk `notifications`) + **4 tabel Fitur Diferensiasi Rubrik**, daftar constraint/index **Bagian 4.2**, dan tabel relasi Eloquent **Bagian 4.3**.
   * Merender dua berkas gambar diagram ERD beresolusi tinggi (`docs/img/erd-inti-modul.png` & `docs/img/erd-diferensiasi-rubrik.png`) serta menyusun **Lampiran B** dengan tangkapan layar implementasi produksi (`PR #85`), fitur rubrik, uji keamanan `403`, status hijau CI GitHub Actions, dan responsivitas mobile `iOS Safari` pada direktori `docs/img/`.
3. **Verifikasi Pengujian Penuh Pasca `PR #85`:**
   * Menjalankan kompilasi seluruh view (`php artisan view:cache` → **0 syntax error**) dan suite pengujian otomatis terhadap database **MySQL 8.0.46** terisolasi dengan hasil **110 passed (452 assertions)** dalam **`13.83s`** (termasuk 42 test `AuthzTest`, 13 test `NotificationQueueTest`, dan 11 test `RubricTieredGradingTest`).

### C. Ringkasan Keseluruhan Kontribusi Proyek (Minggu 1–15) — Bekal Refleksi & UAS
Berikut rangkuman ringkas per bagian dari seluruh pekerjaan saya sepanjang semester berdasarkan riwayat `git shortlog -sn HEAD` (`58` commit: `37` pada akun lokal `Dawassss` + `21` merge PR pada akun `DawwasErry`, termasuk merge `PR #85`):

| Bagian / Modul | Minggu | Ringkasan Pekerjaan & Berkas Utama | Commit Terkait |
|---|---|---|---|
| **1. Basis Data & Optimisasi Index** | 3 & 11 | Merancang migrasi tabel pivot *enrollment* (`course_user` + `unique(['course_id', 'user_id'])`) dan menambahkan composite index performa (`assignments_course_status_due_idx` & `courses_lecturer_status_idx`). | `8d97d8a`, `8436ad0` |
| **2. Modul Tugas (`Assignments`) & Policy** | 5–6 & 12 | Membangun CRUD & view tugas (`AssignmentController`, `assignments/*`) serta membuat **3 Policy keamanan inti** (`AssignmentPolicy`, `SubmissionPolicy`, `GradePolicy`) untuk mencegah IDOR dan *unauthorized grading*. | `0640f56`, `f65b621` |
| **3. Modul Pengumpulan (`Submissions`) & File Privat** | 9, 12, & 14 | Mengimplementasikan unggah berkas privat (`local` disk), deteksi `is_late` server-side, pengumpulan ulang, rekap pengumpulan per MK (`courses/submissions.blade.php`), serta perbaikan **PR #49** (`destroyGrade()` guard sebelum `if ($submission->grade)`, paginasi + SQL sort di `SubmissionController::index()`, & feature test `EnrollmentAndGradingTest`). | `2cb3fae`, `f65b621`, `44ac7b9` |
| **4. Modul Penilaian (`Grades`) & Notifikasi Nilai** | 10 & 14 | Membuat `GradeController`, matriks rekap nilai kelas (`grades/course`), transkrip **Nilai Saya** (`grades/student`), listener & notifikasi nilai keluar (`SendGradeNotification`, `SubmissionGradedNotification`), serta perbaikan **PR #55** (middleware `role:mahasiswa` `/my-grades`, paginasi + eliminasi `@php` matriks di Blade, & feature test `NotificationQueueTest`). | `f17fb88`, `e7c2551` |
| **5. UI/UX Desktop, Maskot KAVI, & Error Kustom** | 11–12 & 15 | Redesign antarmuka tema portal mahasiswa, halaman login, dashboard admin grid 1-3-2, *single-card form*, template paginasi, integrasi 17 aset ilustrasi/maskot KAVI, halaman error kustom `419`/`500`, serta konfigurasi `Asia/Makassar` (WITA) + `Carbon::setLocale('id')`. | `55f1d33`, `4543fab`, `f65b621`, `07bf912`, `d253376` |
| **6. Konsistensi Bahasa, Komponen, & Mobile UX** | 15 | Menyeragamkan istilah `"Notifikasi"` & Bahasa Indonesia di seluruh form/view, menandai field wajib `*`, mengaktifkan tautan 3 kartu metrik dashboard (+ fix route `grades.student`), merapikan aksi Admin (`Lihat →`), serta optimisasi mobile (`<= 768px`): *sticky* header (`overflow-x: clip`), breadcrumb elipsis, metadata 2+1, paginasi peserta 10/hal, collapsible dashboard, dan accordion rekap nilai dosen. | `PR #81` (`d13e029`–`62f9f5b`), `PR #82` (`3dad4cd`–`366aeca`) |
| **7. Review Merge PR, Uji Produksi, & Dokumentasi** | 1–15 | Melakukan review & merge 21 PR di GitHub (`DawwasErry`, termasuk `PR #85`), menulis catatan mingguan Minggu 1–15 (`docs/minggu-01` s.d. `minggu-15`), melaksanakan uji integrasi alur penuh server produksi (`docs/integrasi.md`), serta menyusun laporan akhir + render diagram ERD (`docs/LaporanProyek.md`, `docs/img/*`). | `d9d489b` s.d. `982a345` *(+ dokumen final cabang `dawwas`)* |

> **Poin Refleksi Pribadi yang Bisa Ditekankan saat UAS:**
> 1. **Keamanan & Performa dari Evaluasi Peer Review (`PR #49` & `#55`):** Pernah luput meletakkan `Gate::authorize()` di dalam kondisi `if ($submission->grade)` dan sempat memakai `->get()` + `@php` kalkulasi di Blade; setelah direview, diperbaiki dengan guard paling awal, paginasi SQL, dan memindahkan logika matriks ke `GradeController`.
> 2. **UI Desktop-First Menguras Waktu di Minggu 15:** Fokus awal terlalu berat ke tampilan desktop sehingga pada tahap *mobile check* akhir semester harus merombak overflow *sticky header*, breadcrumb, paginasi daftar peserta, hingga membuat *accordion* khusus HP di `grades/course.blade.php` (pelajaran: uji layar `375px` di setiap PR sejak awal).
> 3. **Konsistensi Bahasa, Route, & Data:** Terlihat jelas pentingnya standar WITA, `Carbon::setLocale('id')`, penamaan istilah (*Notifikasi*), serta pengecekan ulang nama route (`grades.student` vs `grades.my`) dan rumus nilai lintas layar Web-API sebelum integrasi akhir.

---

## Checklist Checkpoint Minggu 15 (`15.4`)

- [x] **Alur penuh dari nol di server produksi:** Sudah dijalankan & didokumentasikan pada [`docs/integrasi.md`](../integrasi.md) (`https://kampuslms-kelompok-02.up.railway.app`).
- [x] **Halaman dalam kondisi nol data (*empty state*):** Sudah diuji pada kondisi 0 data (MK baru `INT534`, notifikasi kosong, rekap nilai kosong) dan dilengkapi di dashboard admin serta seluruh daftar (`PR #84`).
- [x] **Tampilan di layar HP (`<= 768px`):** Sudah dioptimalkan (`sticky` header, breadcrumb elipsis, metadata 2+1, pagination peserta, collapsible list, dan accordion rekap nilai dosen).
- [x] **Menguasai minimal satu fitur bukan tulisan sendiri:** Menguasai alur **Rubrik Penilaian Bertingkat** (Armansyah & Bella) serta **REST API v1 Sanctum & Autentikasi Web** (Chiko).
- [x] **Tabel pembagian kerja cocok dengan `git shortlog`:** Sudah diselaraskan jujur pada `README.md` dan Bab 9 `docs/LaporanProyek.md`.
- [x] **Seluruh test hijau:** `110 passed (452 assertions)` dalam `13.83s` terverifikasi pada **MySQL 8.0.46** pasca `PR #85` & CI GitHub Actions hijau *(siap commit & merge Pull Request dokumentasi final dari cabang `dawwas` ke `main`).*

---

## Bagian CHECKPOINT: Panduan Jawaban & Peragaan Minggu 15 (`15.4`)

Berikut ringkasan jawaban konkret dan bukti yang ditunjukkan untuk menjawab **6 butir Checkpoint Minggu 15** di depan penguji:

---

### 1. Jalankan alur penuh dari nol di server produksi tanpa terhenti
* **URL Produksi Live:** [https://kampuslms-kelompok-02.up.railway.app](https://kampuslms-kelompok-02.up.railway.app)
* **Dokumen & Bukti Pendukung:** [`docs/integrasi.md`](../integrasi.md) dan [`docs/LaporanProyek.md` (Lampiran B)](../LaporanProyek.md#10-lampiran)
* **Alur 7 Tahap yang Didemonstrasikan (Seluruhnya Berjalan Lulus):**
  1. **Admin** login → buat mata kuliah baru, tugaskan dosen pengampu, verifikasi *empty state* awal, lalu daftarkan **20 mahasiswa** (`Mahasiswa Terdaftar: 20 Orang`).
  2. **Dosen** login → unggah materi ke penyimpanan privat (`storage/app/private`) dan terbitkan tugas tenggat besok (`status: published`, `allow_late: true`).
  3. **Mahasiswa** peserta kelas → menerima notifikasi **Tugas Baru** di ikon lonceng & `/notifications`.
  4. **20 Mahasiswa** mengumpulkan tugas → **15** tepat waktu (**Tepat Waktu**), **3** lewat tenggat (**Terlambat**), dan **2** tidak mengumpulkan (`Belum`).
  5. **Dosen** membuka daftar pengumpulan → menilai seluruh **18 berkas** yang masuk hingga menjadi `0 Belum Dinilai` (mendukung penilaian skor manual maupun otomatis lewat **Rubrik Penilaian Bertingkat**).
  6. **Mahasiswa** → menerima notifikasi **Nilai Keluar** (aman tanpa membocorkan angka nilai di payload notifikasi) lalu memverifikasi nilai akhir pada **`Nilai Saya`** (`/my-grades`).
  7. **Admin** memantau hasil akhir lewat `/dashboard`, detail kelas (`/courses/{id}`), daftar pengumpulan kelas (`/courses/{id}/submissions`, dengan filter tugas/status dan tombol `Lihat →` tanpa tombol `Beri Nilai`), dan rekap nilai kelas (`/courses/{id}/grades`).

---

### 2. Tunjukkan satu halaman dalam kondisi nol data. Apakah jelas bagi pengguna?
* **Contoh Halaman Kondisi Nol Data yang Bisa Langsung Ditunjukkan:**
  1. **Pusat Notifikasi Kosong (`/notifications` — `resources/views/notifications/index.blade.php` baris `29–36`):**
     * Menampilkan ikon `🔕`, judul **"Belum Ada Notifikasi"**, dan kalimat penjelas: *"Saat dosen menerbitkan tugas baru atau memberikan penilaian, notifikasi akan otomatis muncul di sini."*
  2. **Detail Mata Kuliah Baru Belum Diisi (`/courses/{id}` — `resources/views/courses/show.blade.php` baris `262–271`, `354–363`, `415–418`):** *(Sudah diuji langsung saat membuat MK sementara `INT534` di produksi)*
     * Seksi **Materi** (`0` data): untuk Dosen/Admin tampil pesan *"Belum ada materi perkuliahan untuk mata kuliah ini."* + tombol **`+ Tambah Materi`**; untuk Mahasiswa tampil *"Belum ada materi perkuliahan. Dosen pengampu akan mengunggahnya saat perkuliahan dimulai."*
     * Seksi **Tugas** (`0` data): untuk Dosen/Admin tampil pesan *"Belum ada tugas perkuliahan untuk mata kuliah ini."* + tombol **`+ Buat Tugas`**; untuk Mahasiswa tampil *"Belum ada tugas perkuliahan. Dosen akan menambahkannya nanti."*
     * Seksi **Peserta** (`0` data): tampil *"Belum ada mahasiswa yang terdaftar di kelas ini."*
  3. **Dashboard Admin (`resources/views/dashboard.blade.php` baris `128–133` & `171–176`):**
     * Saat `$recentUsers` atau `$recentCourses` kosong, tampil pesan jelas disertai tombol aksi cepat **`+ Tambah Pengguna`** / **`+ Buat Mata Kuliah`**.
* **Kesimpulan Jawaban untuk Penguji:** **Ya, jelas bagi pengguna.** Pengguna tidak melihat kotak kosong polos ataupun error pembagian nol (`0` peserta pada `/courses/{id}/grades` juga ditangani aman), dan langsung diarahkan pada pesan penjelasan serta tombol tindakan berikutnya sesuai perannya.

---

### 3. Buka aplikasi dari HP. Ada yang rusak?
* **Bukti Visual Pasca Perapian di Repo (`docs/img/`):**
  * **Pasca `PR #85` (`iOS Safari`):** [`docs/img/mobile-nilai-saya.jpg`](../img/mobile-nilai-saya.jpg) dan [`docs/img/mobile-courses-show.jpg`](../img/mobile-courses-show.jpg)
  * **Bukti Uji Lintas Perangkat (`Android Chrome` & `iOS Safari`):** [`docs/img/mobile-mahasiswa-dashboard.jpg`](../img/mobile-mahasiswa-dashboard.jpg), [`docs/img/mobile-admin-dashboard.jpg`](../img/mobile-admin-dashboard.jpg), [`docs/img/mobile-login-screen.jpg`](../img/mobile-login-screen.jpg), [`docs/img/mobile-dosen-ios-safari.jpg`](../img/mobile-dosen-ios-safari.jpg)
* **Penjelasan Singkat ke Penguji:**
  * *"Saat tahap BREAK Minggu 15 pertama kali dicek di layar ponsel (`<= 768px`), sempat ada 5 kendala tampilan: header tidak sticky karena `overflow-x: hidden`, kartu metadata 3 kolom berdesakan, breadcrumb panjang menumpuk ke bawah, daftar peserta/kartu dashboard terlalu panjang, serta tabel pengumpulan dan rekap nilai melebar keluar layar."*
  * *"Setelah dirapikan pada **PR #82** dan **PR #85**, **sudah tidak ada bagian yang rusak di HP**: header sudah sticky (`overflow-x: clip`), breadcrumb diringkas jadi elipsis (`... ›`), grid metadata jadi `2+1`, daftar peserta terpaginasi `10/halaman` dan section list bisa dilipat (*collapsible*), tabel pengumpulan memakai `$assignment->short_title` + status tunggal ringkas, dan rekap nilai kelas (`/courses/{id}/grades`) memakai baris ringkas yang bisa diketuk (*expandable*)."*

---

### 4. Jelaskan satu fitur yang bukan Anda yang menulisnya
* **Fitur Utama yang Dijelaskan:** **Fitur Diferensiasi #9 — Rubrik Penilaian Bertingkat** *(ditulis oleh **Armansyah** untuk skema, controller, policy, kalkulasi, & test, serta **Bella Alviana** untuk penyesuaian Blade & tampilan mobile).*
* **Inti Penjelasan Alurnya (Siap Ucap 45–60 Detik):**
  1. **Struktur Tabel Terpisah:** Menambah **4 tabel baru** di luar 8 tabel inti wajib (`rubrics` 1-ke-1 ke `assignments`, `rubric_criteria` dengan bobot `weight`, `rubric_levels` dengan `score_percentage`, dan `rubric_assessments` ber-unique `['submission_id', 'rubric_criterion_id']`) sehingga skema inti tetap utuh.
  2. **Otorisasi & Validasi (`RubricPolicy` + `RubricController`):** Pengelolaan & penghapusan dibatasi hanya untuk Admin atau Dosen pengampu mata kuliah terkait (`RubricPolicy@manage/@delete`), sementara Mahasiswa peserta tugas non-draft hanya dapat melihat rincian penilaian miliknya sendiri (`view`). Saat menyimpan (`RubricController::store()`), total bobot seluruh kriteria divalidasi harus tepat **`100%`** dan setiap ID kriteria/level dicek kepemilikannya terhadap `$existingCriteriaIds`/`$existingLevelIds` milik rubrik terkait.
  3. **Hitung Nilai Otomatis & Transaksional:** Saat dosen menilai di `SubmissionController::grade()`, skor tiap kriteria dihitung satu sumber di model `RubricCriterion::calculateScore()` (`round((weight/100) * (score_percentage/100) * maxScore, 2)`), lalu disimpan bersamaan ke `rubric_assessments` dan `grades` di dalam `DB::transaction()` sebelum memicu `event(new SubmissionGraded($submission))`.
  4. **Kunci Integritas (`Rubric::isAssessed()`):** Jika rubrik sudah pernah dipakai menilai di `rubric_assessments`, rubrik otomatis dikunci dari pengubahan maupun penghapusan (baru terbuka kembali jika nilai dihapus lewat `SubmissionController::destroyGrade()` yang ikut membersihkan `rubricAssessments()`).
* *(Cadangan kedua yang juga dikuasai: **REST API v1 Sanctum & Autentikasi Web** karya **Chiko** pada `routes/api.php`, `bootstrap/app.php`, `AuthController`, dan `Api\SubmissionController`.)*

---

### 5. Tunjukkan bahwa tabel pembagian di README cocok dengan `git shortlog`
* **Perintah Verifikasi di Terminal:**
  ```powershell
  git shortlog -sn HEAD
  ```
* **Keluaran Aktual Repositori (`282` Total Commit pasca `PR #85`):**
  ```text
  96  chikoci
  67  BellaAlviana
  56  Armansyah
  37  Dawassss
  21  DawwasErry
   4  kuahtelor
   1  lalacantiks
  ```
* **Pencocokan dengan Tabel `## Anggota` di [`README.md`](../../README.md#L9-L19):**
  1. **Chiko Dhiva Pramana** (`chikoci`) = **`96` commit** → sesuai peran Project Lead, Auth, REST API v1, Docker/Railway, N+1 pengguna, & audit Minggu 15.
  2. **Bella Alviana** (`BellaAlviana` `67` + `lalacantiks` `1`) = **`68` commit** → sesuai peran Modul Mata Kuliah, Materi Privat, Lonceng Notifikasi, Rekap Pengumpulan, & UI/UX responsif (`PR #85`).
  3. **Armansyah** (`Armansyah` `56` + `kuahtelor` `4`) = **`60` commit** → sesuai peran `UserPolicy`/Keamanan, `test-authz.sh`, CI GitHub Actions, Event/Listener Queue, Cache Dashboard, & backend Rubrik Penilaian Bertingkat.
  4. **Dawwas Eryansyah Pratama** (`Dawassss` `37` + `DawwasErry` `21`) = **`58` commit** → sesuai peran Modul Tugas, Pengumpulan & Penilaian, Rekap & Transkrip Nilai, Index Performa, Error `419`/`500`, Konsistensi WITA/Indonesia, Mobile UX, Review Merge PR, Uji Produksi (`docs/integrasi.md`), & Laporan Akhir (`docs/LaporanProyek.md`).
* **Catatan Keterbukaan:** Ketiga alias akun lokal/GitHub yang muncul (`DawwasErry`, `kuahtelor`, `lalacantiks`) dicantumkan secara eksplisit pada `README.md` dan Bab 9 `docs/LaporanProyek.md`. *(Setelah commit dokumentasi final pada cabang `dawwas` ini di-push dan di-merge ke `main`, jumlah commit Dawwas akan bertambah secara wajar sesuai riwayat commit Minggu 15.)*

---

### 6. Seluruh test hijau? Tunjukkan keluaran CI terakhir
* **Hasil Uji Otomatis Terkini (MySQL `8.0.46` terisolasi pasca `PR #85`):**
  ```text
  Tests:    110 passed (452 assertions)
  Duration: 13.83s
  ```
  * Terdiri atas 10 berkas test: `AuthzTest` (42), `PrioritySecurityAndFlowTest` (13), `NotificationQueueTest` (13), `ApiTest` (11), `RubricTieredGradingTest` (11), `FileStorageTest` (9), `EnrollmentAndGradingTest` (7), `ProductionAndSeedingIntegrityTest` (2), `ExampleTest` (1), dan `Unit\ExampleTest` (1).
  * `php artisan view:cache` & `view:clear` → **0 syntax error**.
* **Bukti Keluaran CI GitHub Actions Terakhir (`.github/workflows/ci.yml`):**
  * Tangkapan layar bukti hijau CI tersedia pada [`docs/img/ci-github-actions.jpg`](../img/ci-github-actions.jpg) (`chikoci/kampuslms-kelompok-02`, job `laravel-tests` sukses dalam **`1m 1s`** di atas `ubuntu-latest` + PHP `8.4` + service `mysql:8.0`, menjalankan `migrate:fresh --seed --force`, `php artisan test`, dan `./scripts/test-authz.sh`).
  * Saat Checkpoint berlangsung, tunjukkan juga tab **Actions** pada repositori GitHub `https://github.com/chikoci/kampuslms-kelompok-02/actions` untuk menampilkan status run terbaru yang bercentang hijau.

