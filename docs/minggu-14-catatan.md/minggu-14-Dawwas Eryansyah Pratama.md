# Catatan Praktikum Minggu 14: Debugging dan Testing

**Nama:** Dawwas Eryansyah Pratama  
**NIM:** 10241019  
**Kelompok:** Kelompok 02  
**Peran Utama Proyek:** Otorisasi Tugas (Assignments), Pengumpulan Tugas (Submissions), Penilaian & Nilai (Grading), Indexing Database, serta UI/UX Portal Mahasiswa.

---

## Bagian READ: Membaca Kegagalan (Pengamatan Langsung di Proyek)

Pada tahap READ ini, saya mengaudit test suite proyek KampusLMS Kelompok 02 setelah sinkronisasi branch `main`, melatih pembacaan keluaran kegagalan PHPUnit, menelusuri riwayat exception pada `storage/logs/laravel.log`, dan mengamati query SQL halaman rekap nilai serta daftar pengumpulan menggunakan `DB::listen()`.

### 1. Hasil Audit & Eksekusi `php artisan test`
Perintah pengujian di root proyek `kampuslms-kelompok-02`:
```bash
php artisan test
```
* **Jumlah seluruh test (kondisi terbaru setelah merge `main` + revisi PR #49 & #55):** **101 test** (**1 Unit test + 100 Feature test**) tersebar pada **9 berkas test** (jauh melampaui target minimal 20 feature test pada modul).
* **Sebaran berkas test saat ini:**
  - `tests/Feature/AuthzTest.php`: 42 test *(matriks otorisasi 3 peran, proteksi IDOR, & anti eskalasi peran)*
  - `tests/Feature/PrioritySecurityAndFlowTest.php`: 13 test *(10 test prioritas utama + 3 pelengkap celah `docs/keamanan.md`)*
  - `tests/Feature/NotificationQueueTest.php`: 11 test *(event/listener antrean, guard `/my-grades`, paginasi rekap nilai & skor `0.0`)*
  - `tests/Feature/RubricTieredGradingTest.php`: 10 test *(CRUD rubrik, proteksi hapus rubrik dinilai, & formula skor)*
  - `tests/Feature/ApiTest.php`: 9 test *(autentikasi token Sanctum & endpoint REST API)*
  - `tests/Feature/FileStorageTest.php`: 8 test *(unggah/unduh berkas privat via `Storage::fake('local')`, validasi MIME/ukuran, & anti-IDOR)*
  - `tests/Feature/EnrollmentAndGradingTest.php`: 6 test *(enrollment, hapus nilai `destroyGrade` 403 saat `grade === null`, & paginasi/agregasi pengumpulan dosen)*
  - `tests/Feature/ExampleTest.php`: 1 test
  - `tests/Unit/ExampleTest.php`: 1 test
* **Integrasi CI (`.github/workflows/ci.yml`):** Pipeline GitHub Actions menjalankan service **MySQL 8.0**, mengeksekusi `php artisan migrate:fresh --seed --force`, lalu menjalankan `php artisan test` dan `./scripts/test-authz.sh`.

### 2. Mengamati Keluaran Saat Test Gagal
Saat menjalankan `php artisan test` pada `NotificationQueueTest` dan `EnrollmentAndGradingTest`, saya mengamati langsung cara membaca keluaran kegagalan Laravel Collision / PHPUnit:

```text
   FAILED  Tests\Feature\NotificationQueueTest > student can view and mark own notification as read
  Expected response status code [201, 301, 302, 303, 307, 308] but received 419.
Failed asserting that false is true.

  at tests\Feature\NotificationQueueTest.php:237
    235▕         // Tandai sudah dibaca
    236▕         $postResponse = $this->actingAs($this->student1)->post(route('notifications.read', $notification->id));
  ➜ 237▕         $postResponse->assertRedirect();
```
* **Analisis:** Laravel langsung menampilkan selisih status (`Expected redirect, received 419`) dan menunjuk baris pasti di berkas kita dengan tanda panah `➜ 237`. Kode `419` (CSRF Token Mismatch) mengarahkan diagnosis pada `bootstrap/cache/config.php` lokal yang masih aktif menimpa `APP_ENV=testing`. Setelah menjalankan `php artisan config:clear`, seluruh **10/10** test di `NotificationQueueTest` langsung berubah menjadi **PASS hijau**.

### 3. Penelusuran Exception pada `storage/logs/laravel.log`
Dari pemeriksaan error nyata dan catatan `storage/logs/laravel.log` selama pengembangan:

1. **Error tabel rubrik belum termigrasi (`SQLSTATE[42S02]`):**
   ```text
   Illuminate\Database\QueryException
   SQLSTATE[42S02]: Base table or view not found: 1146 Table 'kampuslms-kelompok-02.rubrics' doesn't exist
   ...
   #14 app/Http/Controllers/AssignmentController.php(77): Illuminate\Database\Eloquent\Model->load(Array)
   ```
   * **Baris pertama yang menunjuk `app/`:** **`app/Http/Controllers/AssignmentController.php` baris 77** (setelah 14 frame `vendor/`). Pengecekan `php artisan migrate:status` menunjukkan migrasi `2026_11_18_000001_create_rubrics_and_criteria_tables` berstatus `Pending`. Setelah `php artisan migrate`, halaman `/assignments/1` langsung normal.
2. **Error pelanggaran lazy loading N+1 (`2026-11-05 12:00:26`):**
   ```text
   local.ERROR: Attempted to lazy load [lecturer] on model [App\Models\Course] but lazy loading is disabled.
   (View: ...\resources\views\courses\index.blade.php / grades\student.blade.php)
   ```
   * **Pelajaran:** `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider` langsung menangkap relasi yang terlupa (`lecturer`) beserta nama berkas view pemanggilnya.

### 4. Pengamatan Query Halaman Rekap Nilai & Pengumpulan via `DB::listen()`
Pengamatan query pada `/courses/{course}/grades` dan `/assignments/{assignment}/submissions` sebagai Dosen pengampu:
* **Sebelum revisi PR #55 & #49:** Query mahasiswa menarik seluruh peserta kelas dengan `->get()` tanpa batas, dan query `submissions` memuat seluruh pengumpulan mata kuliah sekaligus ke RAM.
* **Sesudah revisi:**
  1. Daftar mahasiswa memakai `paginate($perPage)->withQueryString()` (`LIMIT 15 OFFSET ...`, dengan opsi adaptif `15 / 25 / 50` per halaman).
  2. Query `submissions` dibatasi dengan `where user_id in (...)` **hanya** untuk ID mahasiswa yang tampil di halaman aktif, disertai eager loading `with('grade')` dan `$course->loadMissing('lecturer')`.
  3. Pada `SubmissionController::index()`, pengurutan agar mahasiswa yang sudah mengumpulkan tampil paling atas dipindah ke level SQL (`orderByDesc` subquery) sehingga konsisten lintas halaman tanpa memuat semua baris ke memori PHP.
* **Kesimpulan:** Halaman rekap nilai dan pengumpulan tugas kini bebas N+1, hemat memori RAM, dan tetap cepat meskipun jumlah mahasiswa dalam kelas bertambah besar.

---

## Bagian BREAK: Tujuh Percobaan Merusak Test

Pengamatan dari 7 percobaan eksperimen untuk membuktikan perbedaan test yang bermakna versus test yang menipu:

| # | Yang Dicoba | Hasil yang Diamati | Pelajaran Penting |
| :-: | :--- | :--- | :--- |
| 1 | Tulis test yang hanya `assertStatus(200)`, lalu hapus seluruh isi controller-nya | **Test tetap hijau (*false positive*)** meski konten & logika hilang. | Status `200` saja tidak cukup; wajib disertai `assertSee`, `assertViewHas`, atau `assertDatabaseHas`. |
| 2 | Hapus `Gate::authorize()` dari satu controller (`SubmissionController::destroyGrade` / `download`), lalu jalankan test | Test otorisasi langsung **merah** (`Expected 403, received 302/200`). | Membuktikan test benar-benar menjaga keamanan; jika tetap hijau, berarti celah belum tertutup test. |
| 3 | Hapus `RefreshDatabase`, jalankan seluruh test dua kali berurutan | Run kedua gagal akibat data sisa bentrok *unique email* / *unique composite* `(assignment_id, user_id)`. | Setiap test wajib terisolasi pada database bersih agar hasil deterministik. |
| 4 | Tulis test yang bergantung pada data seeder (`User::find(1)` / status acak) | Rentan gagal di CI maupun laptop berbeda karena `DatabaseSeeder` mengacak 60% data nilai. | Selalu buat data uji mandiri memakai **Model Factory**. |
| 5 | Hapus `Storage::fake('local')`, jalankan test unggah berkas | Berkas uji sungguhan menumpuk di `storage/app/private/submissions/`. | Gunakan `Storage::fake()`, `Notification::fake()`, dan `Event::fake()` agar bebas efek samping. |
| 6 | Rusak method `down()` pada satu berkas migrasi, lalu jalankan test | Proses reset `RefreshDatabase` / rollback migrasi gagal. | Migrasi wajib *reversible* (`up()` dan `down()` seimbang). |
| 7 | Tinggalkan `dd()` di dalam controller, lalu jalankan `php artisan test` | Eksekusi PHPUnit langsung berhenti mendadak dan seluruh test setelahnya gagal berjalan. | `dd()` / `dump()` dilarang keras masuk PR; gunakan `Log::info()` untuk pencatatan diagnostik. |

---

## Bagian FIX: Repo Cacat `kampuslms-broken` Branch `w14`

* **Status & Prinsip Perbaikan:** Dikoordinasikan pada pembagian tugas kelompok, dengan menerapkan 5 prinsip anti-test menipu ke seluruh test suite proyek KampusLMS:
  1. Melengkapi test `assertStatus(200)` dengan assertion isi (`assertSee`) dan efek database (`assertDatabaseHas` / `assertDatabaseMissing`).
  2. Menghapus ketergantungan pada data seeder atau urutan test sebelumnya (`RefreshDatabase` + Factory).
  3. Memeriksa status otorisasi secara eksplisit dengan **`assertStatus(403)` / `assertForbidden()`** (bukan sekadar "tidak 200").
  4. Membuktikan kualitas test dengan *mutation check* (merusak fitur/otorisasi sementara dan memastikan test berubah menjadi merah).

---

## Bagian BUILD: Tindak Lanjut Peer Review (PR #55 & PR #49), Feature Test, & Debugging

Seluruh syarat BUILD Minggu 14 pada proyek KampusLMS Kelompok 02 kini telah terpenuhi: **101 test** (jauh di atas minimal 20 feature test), seluruh **15 baris `docs/keamanan.md`** sudah dilengkapi kolom **`Test`**, **`docs/debugging.md`** sudah terdokumentasi di repositori, dan pipeline CI menjalankan `php artisan test`.

### A. Tindak Lanjut 6 Temuan Peer Review (PR #55 & PR #49)

#### 1. Perbaikan 3 Temuan PR #55 (Modul Rekap Nilai — `GradeController`)
| Kategori | Lokasi & Masalah Awal | Perbaikan yang Dikerjakan | Verifikasi |
| :--- | :--- | :--- | :--- |
| **Keamanan** | `routes/web.php` & `GradeController::studentGrades()` belum menolak Dosen/Admin pada `/my-grades`. | Memasang middleware `role:mahasiswa` (`EnsureUserHasRole`) di `routes/web.php` **dan** guard `abort_unless($user && $user->role === 'mahasiswa', 403)` di baris awal controller, sambil mempertahankan eager-load `'lecturer'` dan filter `where('status', '!=', 'draft')`. | Dosen & Admin ditolak **`403 Forbidden`**; Mahasiswa tetap `200 OK` (`NotificationQueueTest`). |
| **Performa** | `GradeController::courseGrades()` menarik seluruh mahasiswa & submission sekaligus (`->get()`). | Mengubah ke paginasi adaptif `paginate($perPage)->withQueryString()` (default 15, opsi *allowlist* `[15, 25, 50]`), membatasi submission dengan `whereIn('user_id', $students->pluck('id'))`, menambah `$course->loadMissing('lecturer')`, serta memperbarui `$students->total()`, `$students->firstItem() + $index`, dan `{{ $students->links() }}` di `grades/course.blade.php`. | Total mahasiswa akurat, halaman 2 lanjut nomor urut, dan query submission terbatas pada halaman aktif. |
| **Struktur MVC** | `resources/views/grades/course.blade.php` memuat 3 blok `@php` untuk lookup submission, penjumlahan skor, warna badge, dan rata-rata. | Memindahkan seluruh perhitungan ke `GradeController::courseGrades()` dalam variabel `$matrix` (pengecekan nilai via `$grade !== null` agar nilai `0.0` tetap tampil akurat, tidak berubah jadi `-`). Tabel Blade kini **0 blok `@php`**. | Nilai `0.0`, badge warna, tautan detail submission, dan rata-rata teruji akurat. |

#### 2. Perbaikan 3 Temuan PR #49 (Modul Pengumpulan & Penilaian — `SubmissionController`)
| Kategori | Lokasi & Masalah Awal | Perbaikan yang Dikerjakan | Verifikasi |
| :--- | :--- | :--- | :--- |
| **Keamanan** | `SubmissionController::destroyGrade()` menaruh `Gate::authorize()` di dalam `if ($submission->grade)`, sehingga terlewati saat nilai masih `null`. | Menambahkan `$submission->loadMissing(['assignment.course', 'grade'])` dan `Gate::authorize('update', $submission->assignment->course)` di baris paling awal method (sebelum `if ($submission->grade)`), lalu tetap menjaga `Gate::authorize('delete', $submission->grade)` saat nilai ada. | Mahasiswa & Dosen MK lain langsung ditolak **`403 Forbidden`** meski `grade === null` (dibuktikan via PHPUnit & DevTools Network `redirect: 'manual'`). |
| **Performa** | `SubmissionController::index()` blok Dosen/Admin memakai `->get()` tanpa paginasi dan `sortByDesc()` di PHP memory. | Mengubah ke paginasi adaptif `paginate($perPage)->withQueryString()` (default 15, opsi `[15, 25, 50]`), memindahkan urutan *"sudah kumpul tampil paling atas, lalu urut nama"* ke level SQL (`orderByDesc` subquery), membatasi `$submissions` dengan `whereIn('user_id', $enrolledStudents->pluck('id'))`, dan menambah `{{ $enrolledStudents->links() }}` di `submissions/index.blade.php`. | Tampilan desktop table & mobile cards tetap rapi dan urutan lintas halaman konsisten. |
| **Struktur MVC** | `resources/views/submissions/index.blade.php` menghitung `$totalEnrolled`, `$submittedCount`, dan `$pendingGrading` lewat `@php`. | Memindahkan ketiga agregasi ke `SubmissionController::index()` dan menghapus blok `@php` agregasi di header Blade. | Angka ringkasan kelas di header tetap akurat untuk seluruh mahasiswa meski sedang di halaman 2. |

### B. Penambahan Feature Test yang Dikerjakan
* **`NotificationQueueTest::test_student_can_view_own_grades_transcript`** *(diperkuat)*: memverifikasi Mahasiswa melihat nilai & feedback (`200 OK`), sementara Dosen dan Admin ditolak **`403 Forbidden`** di `/my-grades`.
* **`NotificationQueueTest::test_course_grades_supports_pagination_and_zero_score`** *(baru)*: memverifikasi paginasi adaptif (`per_page=25`), variabel `$matrix` dari Controller, serta tampilan skor **`0.0`**.
* **`EnrollmentAndGradingTest::test_unauthorized_user_cannot_destroy_grade_even_when_grade_is_null`** *(baru)*: memverifikasi Mahasiswa dan Dosen mata kuliah lain ditolak **`403 Forbidden`** saat memanggil `DELETE /submissions/{id}/grades` pada submission yang belum dinilai (`grade === null`).
* **`EnrollmentAndGradingTest::test_lecturer_submission_index_uses_pagination_and_controller_aggregates`** *(baru)*: memverifikasi paginasi daftar pengumpulan dosen dan variabel agregasi (`$totalEnrolled`, `$submittedCount`, `$pendingGrading`, `$perPage`) dari Controller.

### C. Ringkasan Hasil Pengujian & Sinkronisasi Berkas
* **Berkas PR #55 (`e7c2551`):** `routes/web.php`, `app/Http/Controllers/GradeController.php`, `resources/views/grades/course.blade.php`, `tests/Feature/NotificationQueueTest.php` (**10/10 passed**, 46 assertions).
* **Berkas PR #49 (`44ac7b9`):** `app/Http/Controllers/SubmissionController.php`, `resources/views/submissions/index.blade.php`, `tests/Feature/EnrollmentAndGradingTest.php` (**5/5** uji enrollment, grading, `destroyGrade`, & paginasi lulus di in-memory SQLite).
* **Sinkronisasi `main` (`899ecae`):** Tergabung bersih tanpa konflik dengan `docs/debugging.md`, pembaruan kolom `Test` di `docs/keamanan.md`, `PrioritySecurityAndFlowTest.php` (Chiko), serta optimasi batch upsert rubrik (Arman).

---

## Bagian CHECKPOINT: Gerbang Wawancara Materi 14 (14.4)

Ini penjelasan **6 poin Checkpoint 14 versi file catatan Chiko** ([minggu-14-Chiko Dhiva Pramana.md](file:///d:/PROWEB/kampuslms-kelompok-02/docs/minggu-14-catatan.md/minggu-14-Chiko%20Dhiva%20Pramana.md#L269-L337)), disederhanakan bahasanya supaya gampang kamu pahami dan ingat:

---

### 1. Peragakan: Hapus Satu Fitur, Tunjukkan Test Menjadi Merah
Fitur yang dimatikan adalah **penjaga unduhan tugas** supaya mahasiswa tidak bisa mengunduh tugas milik temannya:

* **File & baris yang dibuka:** [SubmissionController.php](file:///d:/PROWEB/kampuslms-kelompok-02/app/Http/Controllers/SubmissionController.php#L179) baris **179** (`Gate::authorize('download', $submission);`).
* **Test penjaganya:** `test_student_cannot_download_or_view_other_student_submission` di [PrioritySecurityAndFlowTest.php](file:///d:/PROWEB/kampuslms-kelompok-02/tests/Feature/PrioritySecurityAndFlowTest.php).

**Langkah peragaannya:**
1. **Jalankan test saat masih normal (Hijau):**
   ```powershell
   $env:APP_ENV='testing'; $env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'; php artisan test --filter=test_student_cannot_download_or_view_other_student_submission
   ```
   *(Hasil: **PASS hijau**, artinya orang lain berhasil ditolak `403`.)*
2. **Matikan penjaganya sementara:** Buka `SubmissionController.php` baris **179**, tambah `//` di depannya lalu **`Ctrl + S`**:
   ```php
   // Gate::authorize('download', $submission);
   ```
3. **Jalankan test lagi (Merah):** Jalankan perintah yang sama → hasil langsung **FAILED merah** (`Expected response status code [403] but received 200`), artinya mahasiswa lain lolos bisa unduh file temannya.
4. **Kembalikan:** Hapus `//`, **`Ctrl + S`**, jalankan lagi → kembali **PASS hijau**.

> **Inti penjelasannya:** Test ini bukan cuma pajangan. Begitu penjaga keamanannya dimatikan, test langsung protes merah.

---

### 2. Kenapa Test yang Hanya `assertStatus(200)` Sering Tidak Bermakna?
* **Bahasa sederhananya:**
  Status `200` itu cuma bilang *"halaman berhasil kebuka dan tidak error 500"*, tapi **tidak mengecek apakah isinya benar atau salah**.
* **Contoh gampang:** Misal halaman daftar tugas malah kosong, atau tugas rahasia (draf) dosen ikut tampil ke mahasiswa—kalau test cuma cek `assertStatus(200)`, test-nya tetap hijau.
* **Harusnya:** Test juga wajib cek isi halaman (`assertSee` / `assertDontSee`) atau cek data masuk ke database (`assertDatabaseHas`).

---

### 3. Kenapa Test Jalur Ditolak (`403`) Lebih Penting daripada Test Jalur Sukses?
* **Bahasa sederhananya:**
  * Kalau **jalur sukses** rusak (misal tombol simpan mati), orang langsung tahu dan lapor karena tidak bisa dipakai.
  * Kalau **jalur keamanan** yang jebol (misal mahasiswa bisa buka atau unduh tugas teman lewat URL), website kelihatan jalan normal tanpa error, jadi **tidak ada yang sadar kalau data sedang bocor diam-diam**.
  * Selain itu, kita tidak mungkin cek manual semua peran (Admin, Dosen, Mahasiswa) ke semua URL setiap ubah kode—biar test `403` yang otomatis mengeceknya.

---

### 4. Apa Fungsi `RefreshDatabase` & Kenapa Migrasi Harus *Reversible* (`down()`)?
* **Tempat tunjuk di kode:** Baris `use RefreshDatabase;` di [PrioritySecurityAndFlowTest.php](file:///d:/PROWEB/kampuslms-kelompok-02/tests/Feature/PrioritySecurityAndFlowTest.php#L26) baris **26**.
* **Fungsi `RefreshDatabase`:** Mengosongkan dan mereset database ke kondisi bersih setiap kali satu test jalan, supaya data sisa test A tidak mengotori atau bikin bentrok di test B.
* **Kenapa migrasi harus *reversible* (punya `down()` yang benar):** Karena untuk membersihkan ulang database saat testing, Laravel mengandalkan `down()` buat membongkar tabel lalu `up()` buat bikin ulang. Kalau `down()`-nya rusak atau gagal, proses reset macet dan semua test ikut gagal.

---

### 5. Buka `docs/debugging.md`. Ceritakan Satu Bug & Cara Mempersempit Penyebabnya
* **Tempat Peragaan:** [docs/debugging.md](file:///d:/PROWEB/kampuslms-kelompok-02/docs/debugging.md#L7-L26) — **Bug 1: Kegagalan Senyap Notifikasi Penilaian Tidak Terkirim ke Mahasiswa**.
* **Konsep Event & Listener (Analogi Sederhana):**
  * **Event (`SubmissionGraded`):** Ibarat pengeras suara yang mengumumkan ke seluruh sistem: *"Halo, tugas ini baru saja dinilai!"*
  * **Listener (`SendGradeNotification`):** Petugas yang mendengar pengumuman itu, lalu bertugas membuat notifikasi lonceng untuk mahasiswa.
* **Narasi Penjelasan & Cara Mempersempitnya:**
  > *"Awalnya saat dosen simpan nilai, muncul notif sukses tapi lonceng mahasiswa kosong tanpa error. Kami lacak bertahap: pertama cek tabel `grades`, nilainya masuk berarti fitur simpannya aman. Kedua cek tabel `jobs` di database, kosong berarti notifnya memang tidak pernah masuk antrean. Ketiga kami cek `SubmissionController::grade()`, ketemu ternyata kami lupa memanggil `event(new SubmissionGraded)` setelah simpan nilai, dan di listener `failed()` parameter `$event`-nya juga lupa dipasang sehingga log error `submission_id`-nya `null`. Setelah diperbaiki, sekarang kami kunci pakai dua automated test agar tidak terulang lagi."*
* **Test Pencegah Regresi:** `NotificationQueueTest::test_grading_submission_dispatches_event_and_notifies_student_safely` dan `NotificationQueueTest::test_send_grade_notification_failed_handler_logs_submission_id`.

---

### 6. Kenapa `dd()` Tidak Boleh Masuk PR, Sementara `Log::info()` Boleh?
* **`dd()` (*Dump and Die*):** Langsung **mematikan program** dan mencetak isi data mentah ke layar browser. Kalau terbawa ke server asli, website langsung mati di depan pengguna, data dalam sistem bisa bocor, dan `php artisan test` langsung berhenti di tengah jalan.
* **`Log::info()`:** Cuma menulis catatan **diam-diam ke file log server** (`storage/logs/laravel.log`). Tidak kelihatan oleh pengguna dan tidak menghentikan jalannya website, jadi aman dipakai.