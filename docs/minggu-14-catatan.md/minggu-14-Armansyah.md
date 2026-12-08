# Catatan Praktikum Minggu 14: Debugging dan Testing

**Nama:** Armansyah  
**NIM:** 10241013  

---

## Bagian READ: Membaca Kegagalan (Pengamatan Langsung di Proyek)

Pada tahap READ ini, saya menjalankan test suite proyek KampusLMS Kelompok 02 di lokal, mempelajari cara membaca jejak error pada keluaran PHPUnit/Collision serta `storage/logs/laravel.log`, dan memahami struktur query halaman rekap nilai yang bebas N+1.

### 1. Hasil Eksekusi `php artisan test`
Perintah yang dijalankan di root proyek `kampuslms-kelompok-02`:
```bash
php artisan test --compact
```
* **Jumlah seluruh test:** **98 test** (1 Unit test + 97 Feature test, total **382 assertions**).
* **Status:** **98 passed, 0 failed** (durasi eksekusi `28.03s`).
* **Sebaran berkas test saat ini:**
  - `tests/Unit/ExampleTest.php`: 1 test
  - `tests/Feature/AuthzTest.php`: 42 test
  - `tests/Feature/PrioritySecurityAndFlowTest.php`: 13 test
  - `tests/Feature/NotificationQueueTest.php`: 10 test
  - `tests/Feature/RubricTieredGradingTest.php`: 10 test (termasuk 3 test baru untuk proteksi rubrik & kalkulasi nilai)
  - `tests/Feature/ApiTest.php`: 9 test
  - `tests/Feature/FileStorageTest.php`: 8 test
  - `tests/Feature/EnrollmentAndGradingTest.php`: 4 test
  - `tests/Feature/ExampleTest.php`: 1 test

### 2. Mengamati Keluaran Saat Satu Test Sengaja Dibuat Gagal
Saat menguji kegagalan pengujian (misalnya mengirim `GET /login` yang mengembalikan `200`, namun di-assert mengharapkan `403` atau saat ada `ParseError`), Laravel Collision menampilkan keluaran terminal seperti berikut:
```text
   FAILED  Tests\Feature\ReadFailDemoTest > intentional failure demo
  Expected response status code [403] but received 200.
Failed asserting that 200 is identical to 403.

  at ...\ReadFailDemoTest.php:12
     11▕         $response = $this->get('/login');
  ➜  12▕         $response->assertStatus(403);
```
* **Analisis:** Cara membaca error yang efisien adalah mencari **baris pertama yang menunjuk folder `tests/` atau `app/`** dengan tanda panah `➜`, serta melihat ringkasan perbandingan (`Expected ... but received ...`), bukan membaca stack trace internal panjang dari folder `vendor/`.

### 3. Penelusuran Exception pada `storage/logs/laravel.log`
Dari pemeriksaan berkas log aplikasi selama pengembangan proyek:
1. **Error Penyimpanan Mata Kuliah:** Pada stack trace exception, 14 frame teratas berasal dari `vendor/laravel/framework/...`, sedangkan baris pertama yang menunjuk kode aplikasi kita berada di **`app/Http/Controllers/CourseController.php` baris 49** (`Course::create(...)`).
2. **Error Pelanggaran Lazy Loading N+1 (`2026-11-05`):**
   ```text
   local.ERROR: Attempted to lazy load [lecturer] on model [App\Models\Course] but lazy loading is disabled.
   (View: ...\resources\views\courses\index.blade.php)
   ```
   * **Pelajaran:** Mengaktifkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider` sangat membantu karena langsung mencatat nama relasi (`lecturer`), model (`Course`), dan berkas Blade pemanggilnya di log sebelum bocor ke produksi.

### 4. Log Query Halaman Rekap Nilai via `DB::listen()`
Saat membuka halaman rekap nilai kelas (`/courses/1/grades` sebagai Dosen pengampu), hasil pencatatan query menunjukkan tepat **11 query** teroptimasi:
- Pengambilan data mata kuliah (`courses`), daftar tugas (`assignments`), daftar mahasiswa terdaftar (`users` join `course_user`), daftar `submissions` (`WHERE assignment_id IN (...)`), dan daftar `grades` (`WHERE submission_id IN (...)`).
* **Kesimpulan:** Halaman rekap nilai di `GradeController::courseGrades()` bebas dari masalah query N+1 karena relasi `submissions` dan `grade` sudah dimuat serentak menggunakan eager loading (`with('grade')`).

---

## Bagian BREAK: Tujuh Percobaan Merusak Test

Daftar 7 soal percobaan pada tahap BREAK (untuk menguji ketahanan dan keakuratan test suite):
1. Tulis test yang hanya `assertStatus(200)`, lalu hapus seluruh isi controller-nya. *(Amati apakah test tetap hijau)*
2. Hapus `Gate::authorize()` dari satu controller, lalu jalankan test. *(Amati apakah ada test yang merah; jika tidak, berarti ada celah keamanan)*
3. Hapus `RefreshDatabase`, lalu jalankan seluruh test dua kali berurutan. *(Amati bagaimana test saling mengotori database)*
4. Tulis test yang bergantung pada data seeder, lalu jalankan di CI. *(Amati kegagalan karena kondisi database CI berbeda)*
5. Hapus `Storage::fake()`, lalu jalankan test unggah berkas. *(Amati berkas fisik sungguhan yang menumpuk di folder `storage/`)*
6. Rusak satu method `down()` pada salah satu berkas migrasi, lalu jalankan test. *(Amati kegagalan mekanisme `RefreshDatabase`)*
7. Tinggalkan `dd()` di dalam controller, lalu jalankan `php artisan test`. *(Amati bagaimana eksekusi seluruh test setelahnya menjadi berantakan)*

---

## Bagian FIX: Repo Cacat `kampuslms-broken` Branch `w14`

* **Status:** Sudah dikerjakan dan diselesaikan sesuai pembagian tugas kelompok (memperbaiki 8 test menipu agar setiap test memeriksa isi/efek DB dan status `403` yang tepat, serta membuktikan test menjadi merah saat fitur dirusak).

---

## Bagian BUILD: Test Suite KampusLMS & Dokumentasi Debugging

Pelaksanaan tahap BUILD pada kelompok kami telah memenuhi seluruh syarat **Modul 14 (Sub-bab 14.3)**:

### 1. Rancangan & Cakupan Feature Test (Minimal 20 Feature Test)
Seluruh alur utama KampusLMS sudah terlindungi oleh **98 test** (melebihi syarat minimum 20 feature test), yang dikelompokkan ke dalam:
* **Jalur Sukses:** Login/logout, CRUD mata kuliah oleh admin, enroll/unenroll mahasiswa, unggah & unduh materi privat, kumpul tugas (`Storage::fake()`), penilaian standar & rubrik bertingkat otomatis, rekap nilai, dan notifikasi tugas/nilai (`Notification::fake()`).
* **Jalur Ditolak (Anti-IDOR 403 & Guest 302/401):**
  - Guest diblokir ke `/login` (web) dan `401` (API).
  - Mahasiswa dilarang mengunduh/melihat submission mahasiswa lain (`403`), dilarang mengakses kelas yang tidak diikuti (`403`), dan dilarang eskalasi peran `role=admin` (`403`).
  - Dosen lain dilarang mengedit/melihat/menilai mata kuliah yang bukan miliknya (`403`).
  - Admin & mahasiswa dilarang memberi nilai di luar otoritasnya (`403`).
* **Jalur Validasi Gagal:** Penolakan unggah file terlarang (`.php`, > 5 MB), penolakan pengumpulan lewat deadline saat `allow_late = false`, penolakan bobot rubrik != 100%, serta penolakan perubahan/penghapusan rubrik yang sudah dinilai (`isAssessed()`).

### 2. Audit Kualitas Test & Pemetaan `docs/keamanan.md`
* **Berkas Baru `tests/Feature/PrioritySecurityAndFlowTest.php`:** Berisi 13 test prioritas utama dan penutup celah otorisasi menggunakan `RefreshDatabase`, factory mandiri (tanpa ketergantungan seeder), `Storage::fake()`, dan `Notification::fake()`.
* **Audit Test Menipu:** Menguatkan assertion di `AuthzTest` dan `ApiTest` yang sebelumnya hanya mengecek `assertStatus(200)` menjadi pengecekan konten spesifik (`assertSee`) dan verifikasi isi tabel database (`assertDatabaseHas` / `assertDatabaseMissing`).
* **Pemetaan Lengkap `docs/keamanan.md`:** Seluruh **15 baris titik rawan IDOR** telah dilengkapi kolom **Test** berisi nama feature test yang menutup celah tersebut.
* **Pembaruan Fitur Rubrik (`RubricTieredGradingTest`):** Menambahkan 3 test baru pasca *peer review* untuk memastikan rubrik yang sudah dinilai tidak bisa diubah/dihapus dan formula `RubricCriterion::calculateScore()` akurat.

### 3. Dokumentasi Tiga Bug Nyata (`docs/debugging.md`)
Telah disusun pada `docs/debugging.md` yang mencatat gejala, langkah mempersempit penyebab, perbaikan, dan test pencegah regresi untuk 3 bug nyata kelompok:
1. **Bug 1:** Kegagalan senyap notifikasi penilaian tidak terkirim & bug signature `SendGradeNotification::failed()`.
2. **Bug 2:** Error penyimpanan pengumpulan tugas akibat `'user_id'` dan `'is_late'` belum terdaftar di `$fillable` `Submission`.
3. **Bug 3:** `LazyLoadingViolationException` (`Attempted to lazy load [lecturer]`) setelah mengaktifkan `Model::preventLazyLoading()`.

### 4. Status CI & Hasil Eksekusi Akhir
```text
Tests:    98 passed (382 assertions)
Status:   Green Build (Lolos di lokal dan GitHub Actions CI)
```

---

## Bagian CHECKPOINT: Persiapan Wawancara Materi 14 (Jawaban Ringkas & Mudah Diingat)

Berikut adalah panduan jawaban simpel dan langkah peragaan paling mudah untuk menjawab pertanyaan dosen saat wawancara:

---

### 1. Peragakan: hapus satu fitur, tunjukkan test yang menjadi merah karenanya.
* **Bagian yang Paling Mudah Diperagakan:**  
  Proteksi otorisasi unduhan file tugas di `app/Http/Controllers/SubmissionController.php` **baris `261`** (`Gate::authorize('download', $submission);`), atau proteksi rubrik di `app/Http/Controllers/RubricController.php` **baris `88`** (`if ($existingRubric && $existingRubric->isAssessed())`).
* **Langkah Cepat Peragaan (Pilih `SubmissionController`):**
  1. Jalankan di terminal:
     ```bash
     php artisan test --filter=test_student_cannot_download_or_view_other_student_submission
     ```
     *(Hasilnya **PASS hijau**).*
  2. Buka `app/Http/Controllers/SubmissionController.php` baris `180`, lalu matikan sementara dengan memberi komentar `//`:
     ```php
     // Gate::authorize('download', $submission);
     ```
  3. Jalankan ulang perintah test yang sama di terminal -> **Hasilnya langsung MERAH (FAILED)** karena server malah mengembalikan `200` (mahasiswa lain berhasil mengunduh file orang lain), padahal test mengharapkan `403`.
  4. Hapus tanda `//`, simpan, dan jalankan ulang agar kembali **PASS hijau**.
* **Kalimat Simpel ke Dosen:**  
  *"Ini Pak/Bu, awalnya test unduhan ini hijau. Saat penjaga otorisasi `Gate::authorize` di baris 180 saya matikan, test-nya langsung merah karena mahasiswa lain tembus dapat status 200. Waktu saya nyalakan lagi, test kembali hijau. Artinya test ini benar-benar menjaga fitur, bukan test pajangan."*

---

### 2. Kenapa test yang hanya `assertStatus(200)` sering tidak bermakna?
* **Jawaban Simpel:**  
  Karena status `200` cuma membuktikan halamannya bisa dibuka tanpa error server (500), **tetapi tidak mengecek apakah isinya benar atau datanya masuk ke database**.
* **Contoh Mudah:**  
  Kalau isi controller dihapus lalu hanya me-return halaman kosong, test yang cuma `assertStatus(200)` tetap hijau! Jadi test wajib ikut mengecek tulisan di halaman (`assertSee`) atau data di database (`assertDatabaseHas`).

---

### 3. Kenapa test jalur ditolak lebih penting daripada test jalur sukses di aplikasi ini?
* **Jawaban Simpel:**  
  * Kalau **jalur sukses** yang rusak (misal tombol simpan error), pengguna pasti langsung tahu dan melapor karena gagal memakai sistem.
  * Sebaliknya, kalau **jalur ditolak (keamanan)** yang bocor (misal mahasiswa A bisa unduh tugas mahasiswa B lewat URL), aplikasi terlihat lancar-lancar saja tanpa error apa pun—**data bocor diam-diam tanpa ada yang melapor**.

---

### 4. Apa fungsi `RefreshDatabase`? Kenapa migrasi harus reversible agar ia bekerja?
* **Jawaban Simpel:**  
  * **Fungsi `RefreshDatabase`:** Mengosongkan dan mereset ulang database menjadi bersih setiap kali test dijalankan, supaya data sisa dari satu test tidak mengotori test lainnya.
  * **Kenapa harus reversible (`down()`):** Agar database bisa dikembalikan ke kondisi awal (rollback) dengan bersih tanpa meninggalkan tabel sisa sebelum membangun ulang (up()). Jika down() rusak atau kosong, proses reset akan gagal dan membuat pengujian berikutnya error.

---

### 5. Buka `docs/debugging.md`. Ceritakan satu bug: bagaimana Anda mempersempit penyebabnya?
* **Pilih Bug 1 (Notifikasi Penilaian Tidak Terkirim) — Alur Cerita Paling Gampang Diingat:**  
  1. **Gejalanya:** Dosen sudah klik simpan nilai dan muncul pesan sukses, tapi di akun mahasiswa ikon lonceng notifikasinya tetap `0` dan tidak ada pesan error.
  2. **Cara Mempersempit Penyebabnya (3 Langkah):**
     - **Cek Database (`grades`):** Nilainya ternyata masuk. Berarti simpan nilai aman, masalahnya ada di jalur notifikasi.
     - **Cek `.env` & Tabel `jobs`:** Worker dan queue aman, berarti antrean tidak pernah dipicu oleh controller.
     - **Cek Controller & Listener:** Ketemu di `SubmissionController::grade()` sebelumnya lupa memanggil `event(new SubmissionGraded($submission))`, dan di `SendGradeNotification::failed()` kurang parameter `$event` sehingga log error-nya sempat mencatat `submission_id = null`.
  3. **Pencegahan Sekarang:** Sudah dikunci pakai automated test di `NotificationQueueTest` agar tidak pernah terulang lagi.

---

### 6. Kenapa `dd()` tidak boleh masuk PR, sementara `Log::info()` boleh?
* **Jawaban Simpel:**  
  * **`dd()` (*Dump and Die*)** langsung menghentikan jalannya aplikasi dan mencetak isi variabel/data sensitif ke layar browser pengguna (bisa merusak web di produksi dan mengacaukan `php artisan test`).
  * **`Log::info()`** hanya mencatat pesan secara diam-diam di berkas log privat server (`storage/logs/laravel.log`), sehingga aplikasi tetap berjalan normal dan aman dilihat pengguna.
