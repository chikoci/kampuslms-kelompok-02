# Minggu 14
**NAMA:** Bella Alviana  
**NIM:** 10241015  

---

## READ

### 1. Eksekusi & Audit `php artisan test`
Perintah pengujian dijalankan dari direktori akar proyek (`d:\kampuslms-kelompok-02`):
```powershell
php artisan config:clear
php artisan test
```
* **Hasil Pengujian Terbaru:** Seluruh **103 test** (**407 assertions**) berstatus **PASS** dalam **18.20 detik** (1 Unit test + 102 Feature test pada 9 berkas pengujian), dengan rincian:
  - `tests/Feature/AuthzTest.php`: **42 test** (matriks otorisasi 3 peran, proteksi IDOR, & anti-eskalasi peran)
  - `tests/Feature/PrioritySecurityAndFlowTest.php`: **13 test** (alur prioritas utama & pelengkap cakupan `docs/keamanan.md`)
  - `tests/Feature/NotificationQueueTest.php`: **12 test** (antrean notifikasi asinkron, guard status listener, guard `/my-grades`, & paginasi rekap nilai)
  - `tests/Feature/RubricTieredGradingTest.php`: **10 test** (CRUD rubrik, proteksi hapus rubrik yang sudah dinilai, & kalkulasi skor)
  - `tests/Feature/ApiTest.php`: **9 test** (token Sanctum & endpoint REST API)
  - `tests/Feature/FileStorageTest.php`: **8 test** (penyimpanan privat `Storage::fake('local')`, validasi MIME/ukuran, & anti-IDOR unduhan)
  - `tests/Feature/EnrollmentAndGradingTest.php`: **7 test** (enrollment, otorisasi rekap pengumpulan kelas, `destroyGrade`, & paginasi daftar pengumpulan)
  - `tests/Feature/ExampleTest.php`: **1 test**
  - `tests/Unit/ExampleTest.php`: **1 test**

### 2. Mengamati Keluaran Saat Satu Test Sengaja Dibuat Gagal
* **Langkah yang Dilakukan:** Mengubah sementara ekspektasi pada `tests/Feature/EnrollmentAndGradingTest.php` (pada `test_course_submissions_recap_authorization_and_metrics`) dari `->assertStatus(403)` menjadi `->assertStatus(200)`, lalu menjalankan:
  ```powershell
  php artisan test --filter=test_course_submissions_recap_authorization_and_metrics
  ```
* **Keluaran Terminal yang Diamati:**
  ```text
     FAILED  Tests\Feature\EnrollmentAndGradingTest > course submissions recap authorization and metrics
    Expected response status code [200] but received 403.
  Failed asserting that 403 is identical to 200.

    at tests\Feature\EnrollmentAndGradingTest.php:229
      227▕         $this->actingAs($this->mhs1)
      228▕             ->get(route('courses.submissions', $this->course1))
    ➜ 229▕             ->assertStatus(200);
  ```
* **Analisis:** Keluaran Laravel langsung menampilkan nama test yang gagal (`FAILED`), perbandingan nilai harapan vs kenyataan (`Expected 200, received 403`), serta panah `➜` yang menunjuk baris exact pada berkas test (`tests\Feature\EnrollmentAndGradingTest.php:229`). Berkas dikembalikan bersih dengan `git checkout -- tests/Feature/EnrollmentAndGradingTest.php`.

### 3. Penelusuran Exception pada `storage/logs/laravel.log`
* **Perintah Pencarian di PowerShell:**
  ```powershell
  Select-String -Path storage\logs\laravel.log -Pattern "ERROR|SQLSTATE|Exception" | Select-Object -Last 10
  ```
* **Temuan di Log Proyek:**
  1. Pada catatan log tanggal `2026-11-05 12:00:26`, tercatat error `LazyLoadingViolationException`:
     ```text
     local.ERROR: Attempted to lazy load [lecturer] on model [App\Models\Course] but lazy loading is disabled.
     ```
     * **Baris pertama yang menunjuk kode aplikasi (`app/` / `resources/views/`):** Mengarah langsung ke berkas view pemanggil (`resources/views/courses/index.blade.php` dan `resources/views/grades/student.blade.php`), sehingga akar masalah langsung dipersempit ke kurangnya `with('lecturer')` di `CourseController::index()` dan `GradeController::studentGrades()`.
  2. Pada baris `12479` di `storage/logs/laravel.log`, tercatat juga `ParseError`:
     ```text
     [previous exception] [object] (ParseError(code: 0): syntax error, unexpected token "endif", expecting end of file at D:/kampuslms-kelompok-02/storage/framework/views/cd9ab6574b262f3958c111a16d8f0865.php:137)
     ```
     * **Cara Membaca Stack Trace:** Frame `#0` sampai `#24+` menunjuk kode internal `vendor/laravel/framework/...` (`PhpEngine`, `CompilerEngine`, `Pipeline`). Yang dibaca adalah baris exception/frame pertama yang menunjuk direktori kode proyek atau berkas view terkait agar diagnosis langsung tepat sasaran.

### 4. Pengamatan Query Halaman Rekap Nilai & Detail Kelas via `DB::listen()`
* **Langkah yang Dilakukan:** Memasang listener sementara di `app/Providers/AppServiceProvider.php` pada method `boot()`:
  ```php
  DB::listen(function ($query) {
      Log::debug($query->sql, ['bindings' => $query->bindings, 'time_ms' => $query->time]);
  });
  ```
  Lalu mengakses `/courses/1/grades` dan `/courses/1` sebagai Dosen, membaca `Get-Content storage\logs\laravel.log -Tail 30`, dan mengembalikan `AppServiceProvider.php` seperti semula (`git checkout -- app/Providers/AppServiceProvider.php`).
* **Temuan Query yang Diamati:**
  - Teridentifikasi sebelumnya pada `resources/views/courses/show.blade.php` bahwa loop tugas memanggil `$assignment->submissions()->count()` secara berulang (N+1) dan header memanggil `$course->students()->count()` sebanyak 3 kali terpisah, serta di navbar `layout.blade.php` memanggil `unreadNotifications->count()` dua kali sebagai properti Collection.
  - Setelah diperbaiki memakai `withCount('submissions')` (`$assignment->submissions_count`), `loadCount('students')` (`$course->students_count`), dan kueri agregat `unreadNotifications()->count()` di `<x-notification-bell />`, query berulang tersebut hilang sepenuhnya dari log SQL.

---

## BREAK

**1. Tulis test yang hanya `assertStatus(200)`, lalu hapus seluruh isi controller-nya**
- **Prediksi:** Test akan tetap berstatus hijau meskipun fitur pada halaman yang diuji sudah dihapus total, karena status HTTP 200 tidak memvalidasi konten maupun efek ke database.
- **Cara Uji:**
  1. Menambahkan test sementara pada `tests/Feature/ExampleTest.php` yang memanggil `$this->actingAs($dosen)->get('/courses')->assertStatus(200);`.
  2. Menghapus seluruh query dan logic pada `CourseController::index()`, lalu menggantinya menjadi `return response('kosong', 200);`.
  3. Menjalankan `php artisan test --filter=ExampleTest`.
  4. Mengembalikan berkas dengan `git checkout -- app/Http/Controllers/CourseController.php tests/Feature/ExampleTest.php`.
- **Sebenarnya:** Test tetap **PASS (Hijau)** padahal halaman daftar mata kuliah sudah rusak dan tidak menampilkan data sama sekali. Hal ini membuktikan test yang hanya memeriksa `assertStatus(200)` adalah **test yang menipu** (*false positive*); test wajib memeriksa isi (`assertSee`, `assertViewHas`) dan efek basis data (`assertDatabaseHas`).

**2. Hapus `Gate::authorize()` dari satu controller, lalu jalankan test**
- **Prediksi:** Jika test otorisasi sudah ditulis dengan benar (`assertStatus(403)`), menghapus `Gate::authorize()` harus langsung membuat test tersebut merah (*failed*).
- **Cara Uji:**
  1. Mengomentari sementara baris `Gate::authorize('viewSubmissions', $course);` pada `SubmissionController::courseIndex()` di `app/Http/Controllers/SubmissionController.php`.
  2. Menjalankan `php artisan test --filter=test_course_submissions_recap_authorization_and_metrics`.
  3. Mengembalikan berkas dengan `git checkout -- app/Http/Controllers/SubmissionController.php`.
- **Sebenarnya:** Test langsung **FAIL (Merah)** dengan pesan `Expected response status code [403] but received 200` saat mahasiswa (`$this->mhs1`) dan dosen lain (`$this->dosen2`) mengakses rekap pengumpulan kelas. Percobaan ini membuktikan gerbang keamanan endpoint benar-benar terjaga oleh feature test.

**3. Hapus `RefreshDatabase`, jalankan seluruh test dua kali**
- **Prediksi:** Tanpa `RefreshDatabase`, data yang dibuat pada eksekusi pertama tidak dibersihkan sehingga eksekusi kedua akan gagal akibat bentrokan data unik atau hitungan baris yang meleset.
- **Cara Uji:**
  1. Menghapus sementara trait `use RefreshDatabase;` pada `tests/Feature/EnrollmentAndGradingTest.php`.
  2. Menjalankan `php artisan test tests/Feature/EnrollmentAndGradingTest.php` dua kali berturut-turut.
  3. Mengembalikan berkas test dan menyegarkan database (`git checkout -- tests/Feature/EnrollmentAndGradingTest.php` lalu `php artisan migrate:fresh --seed`).
- **Sebenarnya:** Eksekusi pertama meninggalkan data dummy (course, assignment, submission, grade) di database, sehingga pada eksekusi kedua test mengalami kegagalan duplikasi data/hit count yang tidak lagi akurat.

**4. Tulis test yang bergantung pada data seeder, jalankan pada kondisi database bersih (simulasi CI)**
- **Prediksi:** Test akan gagal ketika dijalankan di database bersih seperti di pipeline CI karena `RefreshDatabase` menjalankan migrasi tanpa mengeksekusi `DatabaseSeeder`.
- **Cara Uji:**
  1. Menulis test sementara dengan `RefreshDatabase` aktif yang mengambil user demo secara langsung tanpa factory: `$dosen = User::where('email', 'dosen@kampuslms.test')->first();` lalu `$this->actingAs($dosen)->get('/courses')->assertStatus(200);`.
  2. Menjalankan test tersebut dengan `php artisan test`.
  3. Menghapus test percobaan tersebut.
- **Sebenarnya:** Test langsung **ERROR / FAIL** karena `$dosen` bernilai `null` (`User::where(...)->first()` tidak menemukan baris apa pun pada database kosong setelah `migrate:fresh`). Karena itu setiap test wajib mandiri membuat datanya sendiri menggunakan **Model Factory**.

**5. Hapus `Storage::fake()`, jalankan test unggah**
- **Prediksi:** Tanpa `Storage::fake('local')`, Laravel akan menulis berkas unggahan uji coba secara fisik ke direktori disk asli aplikasi.
- **Cara Uji:**
  1. Mengomentari sementara `Storage::fake('local');` pada `tests/Feature/FileStorageTest.php`.
  2. Menjalankan `php artisan test --filter=test_submission_stored_in_private_disk_with_randomized_filename`.
  3. Memeriksa isi folder `storage\app\private\submissions\` lewat terminal.
  4. Mengembalikan `FileStorageTest.php` dan menghapus berkas uji coba yang tertinggal di `storage\app\private\submissions\`.
- **Sebenarnya:** Ditemukan berkas PDF hasil simulasi test benar-benar tersimpan secara fisik di disk (`storage/app/private/submissions/{id}/...`) dan menumpuk menjadi berkas sampah setelah test selesai.

**6. Rusak satu migrasi `down()`, jalankan pengujian rollback**
- **Prediksi:** Jika method `down()` dikosongkan atau salah nama tabel, proses rollback tidak membersihkan tabel sehingga migrasi ulang akan bertabrakan dan gagal.
- **Cara Uji:**
  1. Mengosongkan sementara isi method `down()` pada `database/migrations/2026_11_18_000001_create_rubrics_and_criteria_tables.php`.
  2. Menjalankan `php artisan migrate:rollback --step=1` lalu `php artisan migrate`.
  3. Mengembalikan berkas migrasi (`git checkout -- database/migrations/...`) dan memulihkan skema (`php artisan migrate:fresh --seed`).
- **Sebenarnya:** Ketika `migrate` dijalankan kembali setelah rollback, muncul error `SQLSTATE[42S01]: Base table or view already exists: 1050 Table 'rubrics' already exists`. Migrasi wajib *reversible* (`up()` dan `down()` saling meniadakan) agar mekanisme reset database berjalan konsisten.

**7. Tinggalkan `dd()` di controller, jalankan test**
- **Prediksi:** `dd()` (*dump and die*) akan menghentikan proses PHP seketika dan memuntahkan output HTML/teks mentah sehingga test setelahnya gagal atau tidak pernah tereksekusi.
- **Cara Uji:**
  1. Menambahkan `dd($courses);` pada `CourseController::index()` di `app/Http/Controllers/CourseController.php`.
  2. Menjalankan `php artisan test tests/Feature/AuthzTest.php`.
  3. Menghapus kembali `dd()` menggunakan `git checkout -- app/Http/Controllers/CourseController.php`.
- **Sebenarnya:** Eksekusi PHPUnit langsung **berhenti mendadak** pada test pertama yang menyentuh `CourseController::index()` (`test_course_index_is_scoped_by_role`), terminal dipenuhi dump data mentah, dan seluruh test setelahnya batal dijalankan.

---
