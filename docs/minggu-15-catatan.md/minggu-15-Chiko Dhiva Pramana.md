# Catatan Praktikum Minggu 15: Integrasi Proyek dan Perapian Akhir

**Nama:** Chiko Dhiva Pramana  
**NIM:** 10241017  
**Kelompok:** 02 - KampusLMS  

---

## Bagian READ: Membaca & Memahami Kode Anggota Lain (45 Menit)

Sesuai aturan Minggu 15, setiap anggota wajib memahami minimal satu fitur yang **bukan** ia tulis sendiri sebagai bekal Checkpoint 15 (poin 4) dan Interview Individu UAS (Minggu 16).

---

### 1. Fitur Utama yang Dipelajari: Rubrik Penilaian Bertingkat (Fitur Diferensiasi)
* **Penulis Asli Kode:** Armansyah (backend, model, controller, policy, migrasi, & feature test) + Bella Alviana (penyesuaian antarmuka Blade & mobile).
* **Fungsi Fitur:** Memungkinkan dosen menyusun kriteria penilaian berbobot (total bobot seluruh kriteria wajib tepat `100%`) beserta tingkatan performa (level & persentase skor), lalu menghitung nilai akhir mahasiswa secara otomatis saat dosen menilai pengumpulan tugas.

#### A. Alur File yang Dilewati Request
1. **Skema Tabel Tambahan (`database/migrations/2026_11_18_000001_create_rubrics_and_criteria_tables.php`):**
   * Menambah 4 tabel di luar 8 tabel inti wajib: `rubrics` (relasi 1-ke-1 `unique` dengan `assignments`), `rubric_criteria` (memuat `weight`), `rubric_levels` (memuat `score_percentage`), dan `rubric_assessments` (menyimpan skor per kriteria tiap submission dengan `unique(['submission_id', 'rubric_criterion_id'])`).
2. **Routing (`routes/web.php` baris `81-83`):**
   * `GET /assignments/{assignment}/rubric` -> `RubricController@manage` (`assignments.rubric.manage`)
   * `POST /assignments/{assignment}/rubric` -> `RubricController@store` (`assignments.rubric.store`)
   * `DELETE /assignments/{assignment}/rubric` -> `RubricController@destroy` (`assignments.rubric.destroy`)
3. **Otorisasi (`app/Policies/RubricPolicy.php`):**
   * `view()` (baris `15-41`): admin, dosen pengampu mata kuliah terkait, serta mahasiswa terdaftar pada tugas non-draft boleh melihat rubrik.
   * `manage()` (baris `47-58`) & `delete()` (baris `63-71`): hanya admin atau dosen pengampu mata kuliah tersebut.
4. **Pengelolaan Rubrik (`app/Http/Controllers/RubricController.php` & `app/Models/Rubric.php`):**
   * `manage()` (baris `21-78`): memanggil `Gate::authorize('manage', [Rubric::class, $assignment])`, memuat `$assignment->rubric()->with(['criteria.levels'])`, dan menyiapkan template 2 kriteria default (`50%` + `50%`) bila tugas belum memiliki rubrik.
   * `store()` (baris `83-189`):
     - Mengecek `$existingRubric->isAssessed()` (baris `88-91`) agar rubrik **tidak bisa diubah** jika sudah pernah dipakai menilai submission mahasiswa (melalui pengecekan di `Rubric::isAssessed()` di `app/Models/Rubric.php` baris `56-64`).
     - Memvalidasi input array kriteria & level (`criteria.*.weight` `0.01-100`, `score_percentage` `0-100`) lalu mengecek total bobot harus tepat `100%` dengan toleransi `abs($totalWeight - 100.0) > 0.05` (baris `116-121`).
     - Menyimpan `rubric`, `criteria`, dan `levels` serta menghapus kriteria/level yang dibuang dari form di dalam `DB::transaction()` (baris `123-185`).
   * `destroy()` (baris `194-212`): memanggil `Gate::authorize('delete', $rubric)` dan juga menolak penghapusan jika `$rubric->isAssessed()` bernilai `true` (baris `203-206`).
5. **Rumus Hitung & Integrasi ke Penilaian (`app/Models/RubricCriterion.php` & `app/Http/Controllers/SubmissionController.php`):**
   * Di `RubricCriterion::calculateScore()` (`app/Models/RubricCriterion.php` baris `59-66`):
     `round(((float) $this->weight / 100.0) * ($percentage / 100.0) * $maxScore, 2)`
   * Di `SubmissionController::grade()` (`app/Http/Controllers/SubmissionController.php` baris `288-369`):
     - Bila tugas punya rubrik dan request mengirim `rubric_levels` (baris `296`), controller me-loop tiap kriteria, memanggil `$criterion->calculateScore($level, (float) $maxScore)` (baris `321`), menjumlahkan ke `$finalScore` (dibatasi maksimal `$maxScore`, baris `332`), lalu menjalankan `DB::transaction()` (baris `334-363`) untuk melakukan `RubricAssessment::upsert(...)` sekaligus `$submission->grade()->updateOrCreate(...)`.
     - Terakhir memanggil `event(new \App\Events\SubmissionGraded($submission));` (baris `365`) agar notifikasi nilai terkirim ke mahasiswa via queue.
   * Di `SubmissionController::destroyGrade()` (baris `395-412`): menghapus `rubricAssessments()` bersama `grade` di dalam transaksi (baris `405-408`) sehingga bila seluruh nilai dihapus, rubrik dapat kembali diedit.
6. **Pengujian Otomatis (`tests/Feature/RubricTieredGradingTest.php`):**
   * Menguji otorisasi kelola rubrik, penolakan saat total bobot bukan `100%`, kalkulasi skor otomatis saat menilai, anti-IDOR rincian rubrik antar mahasiswa, pembersihan `rubric_assessments` saat nilai dihapus, serta proteksi rubrik yang sudah dinilai dari ubah/hapus.

#### B. Ringkasan 1 Menit (Siap untuk Checkpoint 15 Poin 4)
*"Fitur Rubrik Penilaian Bertingkat ini ditulis oleh Armansyah. Di sini dosen bisa membuat beberapa kriteria berbobot yang totalnya wajib tepat 100% dan memilih tingkatan skor seperti Sangat Baik 100% atau Baik 80% melalui `RubricController` dan `RubricPolicy`. Saat dosen menilai pengumpulan tugas di `SubmissionController::grade()`, sistem memakai rumus di model `RubricCriterion::calculateScore()` untuk menghitung skor tiap kriteria, menyimpannya ke `rubric_assessments` dan `grades` dalam satu `DB::transaction`, lalu mengirim notifikasi nilai. Jika rubrik sudah dipakai menilai, `Rubric::isAssessed()` otomatis menguncinya agar tidak bisa diubah atau dihapus supaya integritas nilai tetap terjaga."*

#### C. Pertanyaan / Temuan READ untuk Tahap FIX
1. Di `RubricController::store()` baris `137-168`, `$criterionId = $cData['id'] ?? null;` dan `$levelId = $lData['id'] ?? null;` langsung diteruskan ke `updateOrCreate(['id' => $criterionId], ...)`. **Pertanyaan:** Apa yang terjadi bila ada payload request dimodifikasi sehingga mengirimkan `criteria[0][id]` milik rubrik tugas lain? Karena relasi `$rubric->criteria()` memfilter `rubric_id`, `updateOrCreate` tidak akan menemukannya di rubrik ini dan mencoba meng-insert `id` yang sama sehingga berisiko memicu error Primary Key SQL (`Integrity constraint violation`). Sebaiknya `id` tersebut diverifikasi termasuk dalam `$existingCriteriaIds` / `$existingLevelIds` lebih dulu sebelum dipakai sebagai kunci `updateOrCreate`.

---

### 2. Fitur Kedua yang Dipelajari: Rekap Nilai Kelas & Transkrip Mahasiswa
* **Penulis Asli Kode:** Dawwas Eryansyah Pratama & Bella Alviana (`GradeController`, `GradePolicy`, `grades/course.blade.php`, `grades/student.blade.php`).
* **Alur File & Cara Kerja:**
  1. **Otorisasi (`app/Policies/GradePolicy.php`):**
     * `view()` (baris `27-43`): admin, dosen pengampu kelas terkait, atau mahasiswa pemilik submission.
     * `create()` (baris `52-63`) & `update()` (baris `69-76`): **hanya dosen pengampu** (`admin` dan `mahasiswa` ditolak `403`, sesuai matriks Spesifikasi Bagian 3).
     * `delete()` (baris `81-92`): admin atau dosen pengampu.
  2. **Rekap Nilai Kelas Dosen (`GradeController::courseGrades()` di `app/Http/Controllers/GradeController.php` baris `17-90`):**
     * Memanggil `Gate::authorize('update', $course)` dan `loadMissing('lecturer')`.
     * Mempaginasi mahasiswa (`15`, `25`, atau `50` per halaman), lalu mengambil `Submission` hanya untuk ID mahasiswa di halaman aktif dengan `with('grade')` dan dikelompokkan via `groupBy($submission->user_id . '_' . $submission->assignment_id)` (baris `36-40`) untuk menghindari N+1 query matriks.
     * Seluruh perhitungan rata-rata dan warna badge (`>= 80`, `>= 60`, `< 60`) diproses di controller menjadi objek `$matrix`, dan rata-rata dilindungi dari pembagian nol via `$gradedCount > 0 ? ... : null` (baris `85`).
     * View `resources/views/grades/course.blade.php` menangani kondisi kosong `$students->isEmpty()` & `$assignments->isEmpty()` (baris `32-39`), memakai `overflow-x: auto` di desktop, dan accordion di mobile.
  3. **Transkrip Nilai Saya Mahasiswa (`GradeController::studentGrades()` baris `95-113` & `resources/views/grades/student.blade.php`):**
     * Memastikan peran `mahasiswa` (`abort_unless`), lalu eager load `lecturer`, `assignments` non-draft, dan `assignments.submissions` milik mahasiswa login beserta `grade`.

#### Pertanyaan / Temuan READ untuk Tahap FIX
1. **Perbedaan cara hitung nilai akhir antar layar:** Di `GradeController::courseGrades()` baris `85`, rata-rata mahasiswa pada satu mata kuliah dihitung sebagai `totalScore / $gradedCount` (rata-rata aritmetika skor mentah), sedangkan di `resources/views/grades/student.blade.php` baris `51-52`, `Nilai Akhir` mahasiswa dihitung `($totalAchievedScore / $totalMaxPossibleScore) * 100`. Jika semua tugas `max_score = 100` hasilnya sama, namun jika ada tugas dengan `max_score` berbeda (misalnya `50`), angka rata-rata dosen dan nilai akhir mahasiswa bisa berbeda.
2. **Ketidaksinkronan Web vs API (`Api\SubmissionController::grade()`):** Pada `app/Http/Controllers/Api/SubmissionController.php` baris `46-52`, peran `admin` diizinkan memberi nilai via endpoint `PUT /api/v1/submissions/{id}/grade` dan tidak memanggil `event(new SubmissionGraded($submission))`, berbeda dengan jalur Web (`GradePolicy::create()` melarang `admin` memberi nilai dan `SubmissionController::grade()` memicu event notifikasi). Perlu diputuskan apakah dibiarkan mengikuti tes API yang ada atau diselaraskan.

---

### 3. Fitur Ketiga yang Dibaca: Pengelolaan Materi Privat (`MaterialController`)
* **Penulis Asli Kode:** Bella Alviana (`app/Http/Controllers/MaterialController.php` & `app/Policies/MaterialPolicy.php`).
* **Cara Kerja:** Berkas materi diunggah ke disk privat `local` (`storage/app/private/materials/{course_id}`), hanya bisa diunduh lewat endpoint `materials.download` dengan `Gate::authorize('download', $material)`, dan file lama otomatis dihapus saat materi diperbarui atau dihapus.
* **Temuan READ untuk Tahap FIX:** Di `MaterialController::store()` (baris `42-60`) sudah terdapat pemeriksaan `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_PARTIAL`, dll., tetapi di `MaterialController::update()` (baris `128-157`) pengecekan error upload PHP dan opsi pengubahan tipe materi (`file`/`link`/`text`) belum seragam dengan `store()`.

---

### 4. Ringkasan Modul yang Saya Jelaskan ke Pasangan (Bagian Chiko)
Materi yang saya jelaskan ke rekan kelompok pada sesi READ berpasangan:
* **Autentikasi, Session Fixation, Brute Force Throttling, & Lupa Kata Sandi:** `AuthController.php` (`RateLimiter::tooManyAttempts`, `session()->regenerate()`, `invalidate()`, `regenerateToken()`) dan `PasswordResetController.php`.
* **Manajemen Pengguna & Anti Privilege Escalation:** `User.php` (`role` di luar `$fillable`), `UserPolicy.php`, serta perbaikan nested eager loading `courses.lecturer` pada `UserController::show()` (`commit 33b396c`).
* **REST API v1 & Laravel Sanctum:** `routes/api.php`, `Api/AuthController.php`, API Resources, serta pembatas `throttle:5,1` dan `throttle:60,1`.
* **Produksi & Anti-Duplikasi Seeder:** `Dockerfile`, `docker/entrypoint.sh`, dan guard idempoten di `DatabaseSeeder.php` (`commit e1c69d8` & `bd5029c`).

---

## Bagian FIX & BUILD (Perapian Kode, Konsistensi, & Dokumentasi)

Seluruh temuan dari tahap READ, Prompt Pack A, dan Prompt Pack B ditindaklanjuti dalam perbaikan berikut:

1. **Keamanan & Validasi Backend:**
   * `RubricController::store()` kini memvalidasi kepemilikan `id` kriteria dan level terhadap `$existingCriteriaIds` / `$existingLevelIds` milik rubrik terkait sebelum `updateOrCreate` (cegah bentrok Primary Key antar rubrik).
   * `Api\SubmissionController::grade()` diselaraskan dengan spesifikasi proyek & `GradePolicy`: hanya Dosen pengampu yang diizinkan menilai (`admin` ditolak `403`), batas `score` mengikuti `max_score` tugas, serta memicu `event(new SubmissionGraded($submission))`.
   * Menarik logika pengecekan error unggahan PHP (`UPLOAD_ERR_*`) ke trait `app/Http/Controllers/Concerns/ValidatesUploadedFiles.php` dan menerapkannya pada `SubmissionController::store()`, `MaterialController::store()`, serta `MaterialController::update()`.
2. **Kebenaran Data & Migrasi:**
   * `GradeController::courseGrades()` kini menghitung rata-rata berdasarkan persentase berbobot nilai maksimal `($totalAchievedScore / $totalMaxPossibleScore) * 100` (identik dengan transkrip `grades/student.blade.php`), dengan pewarnaan badge berbasis persentase.
   * Menambahkan migrasi reversible `2026_12_02_000001_add_closed_status_to_assignments_table.php` untuk menambah nilai ENUM `'closed'` pada kolom `assignments.status` di MySQL (menghindari SQLSTATE `1265 Data truncated`), serta menyelaraskan query mahasiswa (`status != 'draft'`) di `AssignmentController::index()`, `CourseController::show()`, dan `Api\CourseController::assignments()`.
3. **Empty State, Error Page, Konsistensi, & Kode Mati:**
   * Menambahkan `@empty` beserta tombol aksi pada Dashboard Admin (`$recentUsers` & `$recentCourses`) serta melengkapi empty state pada halaman daftar mata kuliah, pengguna, materi, tugas, pengumpulan, dan rekap nilai (membedakan kondisi filter aktif vs nol data).
   * Menyelaraskan tampilan `resources/views/errors/404.blade.php` dengan gaya kartu `403`, `419`, dan `500`.
   * Menyeragamkan label bahasa Indonesia (`Diterbitkan`, `Draf`, `Ditutup`, `Berkas`, `Tautan`, `Teks`, `Administrator`, `Dosen`, `Mahasiswa`) menggantikan `ucfirst` bahasa Inggris, serta memakai relasi eager-loaded pada `assignments/show.blade.php` dan `CourseController::show()`.
   * Menghapus rute pendaftaran ganda (`admin.register`, `admin.register.store`, `register.post`, `users.create`, `users.store`), method `UserController::create/store`, serta berkas mati `users/create.blade.php`, `welcome.blade.php`, dan `StoreUserRequest.php`.
4. **Pint & Dokumentasi:**
   * Menjalankan `./vendor/bin/pint` sampai seluruh berkas PHP lulus tanpa error.
   * Melengkapi `README.md` (Fitur Wajib & Diferensiasi Rubrik Penilaian Bertingkat, Teknologi, Test, Deployment, Struktur Dokumentasi, dan pembagian peran jujur sesuai `git shortlog`), serta menyelaraskan `docs/api.md` dan `docs/debugging.md`.
   * Catatan pembagian sisa BUILD bersama tim: uji alur penuh produksi (`docs/integrasi.md`) dan penyusunan laporan akhir dikerjakan oleh anggota kelompok lain.

---

## Lampiran Ringkas Hasil Prompt Pack Minggu 15 (A, B, C, D)

* **Prompt Pack A (Audit Kelengkapan & Konsistensi):**
  * *Route tak tertaut:* `admin.register.store`, `register.post`, `users.create`, `users.store` (tumpang tindih pendaftaran user antara `AuthController` dan `UserController`), serta `courses.materials.index` & `courses.assignments.index`.
  * *Controller tergemuk:* `SubmissionController.php` (`413` baris) menangani 5 tanggung jawab sekaligus + duplikasi cek `UPLOAD_ERR_*` dengan `MaterialController.php`.
  * *Ketidakseimbangan fitur:* `CourseController::index()` & `UserController::index()` punya pencarian `q` + filter, sedangkan `AssignmentController::index()`, `MaterialController::index()`, `NotificationController::index()`, dan `GradeController::courseGrades()` belum punya pencarian; serta status tugas `closed` tersembunyi di query mahasiswa (`where('status', 'published')`).
  * *Sisa hal kecil setelah `PR #81`:* 4 titik `ucfirst` berbahasa Inggris (`assignments/index.blade.php` baris `34, 104`, `users/show.blade.php` baris `110`, `materials/index.blade.php` baris `89`, label `Admin` vs `Administrator`), gaya `404.blade.php` yang beda dengan `403/419/500`, query berulang di `assignments/show.blade.php` baris `67, 77` & `CourseController::show()` baris `95, 104, 109`, serta view mati `users/create.blade.php` dan `welcome.blade.php`.
* **Prompt Pack B (Uji Empty State):**
  * *Bug nol data utama:* `dashboard.blade.php` Admin (`$recentUsers` baris `109-123` & `$recentCourses` baris `146-156`) memakai `@foreach` tanpa `@empty` sehingga tampil kotak kosong polos saat data nol.
  * *Pesan kurang tepat/pasif:* `courses/index.blade.php` baris `135` & `courses/submissions.blade.php` baris `197` menulis *"sesuai filter"* meski user tidak memfilter; `submissions/index.blade.php`, `assignments/index.blade.php`, `materials/index.blade.php`, `grades/course.blade.php`, dan `users/index.blade.php` belum memberi tombol aksi cepat saat kosong.
  * *Data sangat banyak:* Materi & tugas di `courses/show.blade.php` serta `$myCourses`/`$pendingSubmissions` di Dashboard Dosen belum dipaginasi/dibatasi.
* **Prompt Pack C (Persiapan Presentasi 15 Menit):**
  * Alur demo 1 cerita bersambung dari Admin -> Dosen -> Rubrik -> Mahasiswa (+ notifikasi & cek 403) -> Penilaian -> Rekap -> Dashboard Admin + bukti CI & `curl -I /.env` (`https://kampuslms-kelompok-02.up.railway.app`).
  * Daftar 10 pertanyaan sulit beserta file kode/dokumen rujukan untuk dipelajari mandiri.
* **Prompt Pack D (Kerangka Refleksi Bab 8 Laporan):**
  * 4 area keputusan penyita waktu (iterasi UI/mobile berulang, alur submission-grading-notifikasi, deployment Railway/Docker, serta penyelarasan test CI & N+1).
  * 4 pola masalah + 5 pertanyaan reflektif untuk dijawab jujur oleh anggota kelompok di Bab 8 Laporan Proyek.
