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

---

## Bagian CHECKPOINT: Gerbang Evaluasi Akhir Minggu 15 (`15.4`)

Panduan jawaban 6 butir Checkpoint 15.4 yang ringkas, langsung ke inti, sesuai spesifikasi proyek & ketentuan Materi 1-15, serta dilengkapi langkah peragaan detail di server produksi, browser, HP, kode, terminal, dan GitHub Actions.

---

### 1. Jalankan alur penuh dari nol di server produksi tanpa terhenti.
* **Jawabannya:**
  Seluruh alur akademik inti KampusLMS (Admin -> Dosen -> Rubrik Penilaian -> Mahasiswa -> Notifikasi -> Penilaian -> Rekap Nilai -> Pemantauan Admin) berjalan penuh di server produksi **HTTPS Railway** tanpa error `500`, tanpa putus rute, dan tetap mengikuti batasan hak akses per peran (`admin` tidak bisa memberi nilai; mahasiswa hanya melihat tugas non-draf dan submission miliknya).
* **Tempat & Akun Peragaan:**
  * **Server Produksi:** `https://kampuslms-kelompok-02.up.railway.app`
  * **Bukti Uji Terdokumentasi:** `docs/integrasi.md`
  * **Siapkan 2 Jendela Browser:** Browser normal untuk **Admin** dan **Dosen**, jendela **Incognito/Penyamaran** untuk **Mahasiswa** (agar tidak perlu sering login-logout).
  * **Akun Demo:** `admin@kampuslms.test`, `dosen@kampuslms.test`, `mahasiswa@kampuslms.test` (gunakan kata sandi akun demo aktif di produksi).
* **Langkah Peragaan Detail (Buat MK Sementara `DEMO15` Lalu Bersihkan di Akhir):**
  1. **Cek Server Live & Keamanan Awal:**
     - Buka `https://kampuslms-kelompok-02.up.railway.app` -> tunjukkan gembok **HTTPS aktif** dan tamu otomatis diarahkan ke `/login`.
  2. **Admin - Buat Mata Kuliah & Daftarkan Mahasiswa:**
     - Login sebagai **Admin** (`admin@kampuslms.test`), buka menu **Mata Kuliah** (`/courses`) -> klik **`+ Mata Kuliah`**.
     - Isi Kode: `DEMO15`, Nama: `Uji Integrasi Akhir`, SKS: `3`, Status: `Aktif`, Dosen Pengampu: `Dr. Dosen Pengampu, M.Kom.`, klik **`Simpan Mata Kuliah`**.
     - Di halaman detail kelas (`/courses/{id}`), bagian **Peserta Mahasiswa Terdaftar**, pilih `Mahasiswa Uji Coba` lalu klik **`+ Daftarkan`** -> jumlah peserta berubah menjadi `1 Orang`.
  3. **Dosen - Unggah Materi Privat, Buat Tugas, & Pasang Rubrik (Fitur Diferensiasi):**
     - Logout Admin -> login sebagai **Dosen** (`dosen@kampuslms.test`) -> buka kelas `DEMO15`.
     - Pada seksi **Materi Perkuliahan**, klik **`+ Materi`** -> pilih `Berkas Dokumen` (PDF/PPTX/DOCX maks 20 MB), pilih 1 berkas PDF kecil (atau `Catatan Teks Saja`), klik **`Simpan Materi`**.
     - Kembali ke kelas `DEMO15`, pada seksi **Tugas Akademik**, klik **`+ Tugas`** -> isi Judul `Tugas Demo Akhir`, Batas Waktu besok, Nilai Maks `100`, Status `Diterbitkan`, centang izinkan terlambat, klik **`Terbitkan Tugas`**.
     - Di halaman detail tugas (`/assignments/{assignment}`), klik **`Buat Rubrik`** -> tunjukkan total bobot wajib tepat `100%` (template 2 kriteria `50%` + `50%`), lalu klik **`Simpan Rubrik`**.
  4. **Mahasiswa (Incognito) - Cek Notifikasi Tugas, Unduh Materi, & Kumpul Jawaban:**
     - Login sebagai **Mahasiswa** (`mahasiswa@kampuslms.test`) di jendela Incognito.
     - Tunjukkan ikon **lonceng notifikasi** di navbar memunculkan pemberitahuan `Tugas Baru`, lalu masuk ke kelas `DEMO15`.
     - Klik ikon unduh pada materi (`/materials/{id}/download`) untuk membuktikan berkas tersimpan di disk privat (`local`) dan dapat diunduh peserta terdaftar.
     - Buka `Tugas Demo Akhir` -> tunjukkan bagian **Rubrik Penilaian** (`Total Bobot: 100%`) terlihat oleh mahasiswa -> pilih berkas `.pdf` jawaban -> isi catatan opsional -> klik **`Kumpulkan Tugas Sekarang`**. Status berubah menjadi **Dikumpulkan**.
  5. **Dosen - Nilai Submission Otomatis dengan Rubrik:**
     - Di jendela **Dosen**, buka detail `Tugas Demo Akhir` -> klik **`Lihat Semua Pengumpulan ->`** -> buka detail jawaban mahasiswa (`/submissions/{submission}`).
     - Pilih level tiap kriteria (misal kriteria 1 `Sangat Baik 100%` dan kriteria 2 `Baik 80%`) -> tunjukkan **Estimasi Nilai Rubrik** otomatis terhitung `90.00/100`, isi umpan balik, klik **`Simpan Penilaian`**.
  6. **Mahasiswa - Cek Notifikasi Nilai (Tanpa Bocor Skor) & Transkrip `Nilai Saya`:**
     - Refresh jendela **Mahasiswa** -> ikon lonceng memunculkan notifikasi `Nilai Keluar` (hanya info judul tugas & tautan, tanpa membocorkan angka nilai di payload notifikasi).
     - Klik notifikasi -> buka **`Detail Lembar Pengumpulan ->`** -> tunjukkan nilai `90.00 / 100` beserta rincian skor tiap kriteria rubrik.
     - Buka menu **Nilai Saya** (`/my-grades`) -> klik kartu `Uji Integrasi Akhir` -> tunjukkan nilai akhir dan huruf mutu tampil akurat.
  7. **Dosen - Cek Rekap Nilai Kelas:**
     - Di jendela **Dosen**, buka detail `DEMO15` -> klik tombol **`Nilai`** (`/courses/{id}/grades`) -> tunjukkan tabel matriks nilai dan rata-rata berbobot sudah terisi `90.0`.
  8. **Admin - Bersihkan Data Demo & Tunjukkan Catatan Pengujian Penuh:**
     - Login kembali sebagai **Admin**, hapus kelas `DEMO15` agar database produksi kembali rapi, lalu buka `docs/integrasi.md` untuk menunjukkan uji skenario penuh 20 mahasiswa yang sudah tercatat.
* **Kalimat ke Dosen:**
  *"Seluruh alur dari nol di server HTTPS produksi berjalan utuh tanpa terhenti Pak/Bu: Admin membuat kelas dan mendaftarkan mahasiswa, Dosen mengunggah materi privat serta tugas ber-rubrik, Mahasiswa menerima notifikasi dan mengumpulkan file, lalu Dosen menilai otomatis lewat rubrik hingga muncul di Rekap Nilai dan Transkrip Nilai Saya."*

---

### 2. Tunjukkan satu halaman dalam kondisi nol data. Apakah jelas bagi pengguna?
* **Jawabannya:**
  Ya, jelas bagi pengguna. Aplikasi tidak menampilkan halaman putih kosong atau error pembagian nol (`division by zero`). Setiap kondisi data kosong sudah memiliki tampilan **empty state** (pesan penjelas dalam Bahasa Indonesia, gambar/ikon ilustrasi, dan tombol langkah berikutnya sesuai peran), sekaligus membedakan kondisi **"belum ada data sama sekali"** dengan **"hasil pencarian/filter tidak ditemukan"**.
* **Tempat & File Terkait:**
  * Detail Kelas kosong (Materi, Tugas, Peserta): `resources/views/courses/show.blade.php` baris `262-270`, `354-362`, `415-418`.
  * Rekap Nilai kelas tanpa peserta/tugas: `resources/views/grades/course.blade.php` baris `32-43`.
  * Daftar Mata Kuliah kosong / hasil filter kosong: `resources/views/courses/index.blade.php` baris `132-149`.
  * Pusat Notifikasi kosong: `resources/views/notifications/index.blade.php` baris `29-36`.
* **Langkah Peragaan Detail (Aman Tanpa Menghapus Data Asli Produksi):**
  1. **Opsi 1 - Mata Kuliah Baru yang Masih Kosong (Alur Nyata 0 Data):**
     - Login sebagai **Admin** atau gunakan `DEMO15` sebelum diisi materi/tugas/peserta.
     - Buka halaman detail kelas (`/courses/{id}`) -> tunjukkan ke dosen bahwa 3 seksi langsung jelas: Materi menampilkan *"Belum ada materi perkuliahan..."* + tombol **`+ Tambah Materi`** (khusus Dosen/Admin), Tugas menampilkan *"Belum ada tugas perkuliahan..."* + tombol **`+ Buat Tugas`**, dan Peserta menampilkan *"Belum ada mahasiswa yang terdaftar di kelas ini."*
     - Klik tombol **`Nilai`** (`/courses/{id}/grades`) -> tunjukkan tidak terjadi error pembagian nol; sistem menampilkan pesan *"Belum ada mahasiswa yang terdaftar di mata kuliah ini."* lengkap dengan tombol **`Kelola Peserta Kelas`**.
  2. **Opsi 2 - Pencarian/Filter 0 Hasil & Notifikasi Kosong:**
     - Buka menu **Mata Kuliah** (`/courses`), ketik `ZZZ999` pada kolom pencarian lalu klik **`Filter`**. Tunjukkan ilustrasi kalender kosong (`calendar-empty.png`), pesan *"Belum ada mata kuliah yang sesuai dengan pencarian atau filter Anda."*, dan tombol **`Atur Ulang Filter`**.
     - Buka menu **Notifikasi** (`/notifications`) pada akun yang belum punya pemberitahuan (misal **Admin**) -> tampil ikon lonceng mati, judul **"Belum Ada Notifikasi"**, dan kalimat penjelas kapan notifikasi akan masuk.
* **Kalimat ke Dosen:**
  *"Saat nol data, halaman tetap informatif Pak/Bu. Pengguna langsung tahu alasannya dan langsung diberi tombol aksi seperti `+ Tambah Materi`, `Kelola Peserta Kelas`, atau `Atur Ulang Filter`, dan di rekap nilai tidak terjadi error pembagian nol."*

---

### 3. Buka aplikasi dari HP. Ada yang rusak?
* **Jawabannya:**
  Tidak ada yang rusak. Tampilan untuk layar ponsel (`<= 768px` dan `<= 640px`) sudah disesuaikan agar muat rapi tanpa menggeser layar ke samping (*horizontal overflow* aman), header atas tetap menempel saat halaman digulir (*sticky header*), menu berubah menjadi laci samping (*sidebar drawer*), dan tabel besar seperti Rekap Nilai Dosen maupun Daftar Peserta berubah menjadi kartu/accordion yang mudah diketuk di HP.
* **Bukti Kode & Dokumentasi:**
  * Layout & media query responsif: `public/css/style.css` (`overflow-x: clip` pada baris `1597-1636` agar `position: sticky` tetap bekerja).
  * Ringkas breadcrumb panjang di HP (`... ›`): `resources/views/components/breadcrumb.blade.php` baris `10-24`.
  * Seksi dapat dilipat (*collapsible*) & paginasi peserta 10/halaman: `resources/views/courses/show.blade.php` dan `resources/views/dashboard.blade.php`.
  * Kartu accordion rekap nilai di HP & daftar pengguna mobile: `resources/views/grades/course.blade.php`, `resources/views/grades/student.blade.php`, dan `resources/views/users/index.blade.php`.
  * 4 tangkapan layar uji langsung di Android Chrome & iOS Safari: `docs/deployment.md` baris `179-205` (`docs/img/mobile-*.jpg`).
* **Langkah Peragaan Detail (Bisa dari HP Langsung atau Simulasi Mobile Browser):**
  1. Buka `https://kampuslms-kelompok-02.up.railway.app` langsung di HP *(atau di Chrome PC tekan `F12` -> `Ctrl + Shift + M` -> pilih `iPhone SE 375x667` / `iPhone 12 Pro 390x844`)*.
  2. Pada **Halaman Login**: tunjukkan ilustrasi maskot, form input, dan tombol masuk tersusun proporsional tanpa terpotong ke kanan.
  3. Login sebagai **Mahasiswa**:
     - Tunjukkan **Dashboard** tersusun vertikal 1 kolom, tidak melebar ke samping.
     - Ketuk **tombol menu garis tiga (hamburger)** di kiri atas untuk membuka drawer navigasi, lalu tutup kembali.
     - Gulir halaman ke bawah -> tunjukkan **sticky header** tetap berada di atas layar.
     - Buka satu mata kuliah (`/courses/1`) -> tunjukkan breadcrumb panjang otomatis teringkas menjadi `... ›`, 3 kotak metadata tidak bertabrakan, dan seksi **Materi Perkuliahan** / **Tugas Akademik** bisa diketuk untuk dilipat/dibuka.
     - Buka menu **Nilai Saya** (`/my-grades`) -> ketuk nama mata kuliah untuk membuka kartu nilai (accordion).
  4. Login sebagai **Dosen** -> buka `/courses/1/grades`: tunjukkan tabel matriks nilai yang lebar di desktop otomatis berubah menjadi kartu ringkas per mahasiswa yang bisa diketuk untuk melihat nilai tiap tugas.
* **Kalimat ke Dosen:**
  *"Kami sudah menguji tampilan HP langsung di Android dan iOS Safari serta mengoptimalkannya di breakpoint <= 768px Pak/Bu. Header tetap sticky dengan overflow-x: clip, breadcrumb teringkas, peserta dipaginasi, dan matriks nilai dosen berubah menjadi accordion agar tidak ada tabel yang melebar keluar layar HP."*

---

### 4. Jelaskan satu fitur yang **bukan** Anda yang menulisnya.
* **Fitur yang Dipilih:** **Rubrik Penilaian Bertingkat** (Fitur Diferensiasi Kelompok).
  * **Penulis Kode Asli:** Backend, migrasi, model, policy, controller, dan feature test oleh **Armansyah**; penyesuaian tampilan Blade & mobile oleh **Bella Alviana**.
* **Jawabannya (Ringkas & Lengkap Alurnya):**
  1. **Kegunaan:** Dosen bisa menyusun rubrik berisi beberapa kriteria dengan bobot persen (totalnya **wajib tepat 100%**) beserta tingkatan skor (misal *Sangat Baik 100%*, *Baik 80%*). Saat menilai tugas mahasiswa, dosen cukup memilih level tiap kriteria, lalu sistem otomatis menghitung skor akhirnya.
  2. **Database (Tanpa Mengubah 8 Tabel Inti):** Dibuat 4 tabel baru di `database/migrations/2026_11_18_000001_create_rubrics_and_criteria_tables.php`: `rubrics` (`assignment_id` unique), `rubric_criteria` (`weight`), `rubric_levels` (`score_percentage`), dan `rubric_assessments` (unik per pasangan `submission_id` & `rubric_criterion_id`).
  3. **Otorisasi & Pengelolaan:**
     - `app/Policies/RubricPolicy.php`: hanya Admin atau Dosen pengampu kelas terkait yang boleh mengelola/menghapus rubrik (`manage`, `delete`); mahasiswa terdaftar boleh melihat rubrik tugas non-draf (`view`).
     - `app/Http/Controllers/RubricController.php`: method `store()` mengecek total bobot wajib `100%` (baris `115-120`) serta memastikan `id` kriteria/level yang dikirim benar-benar milik rubrik terkait (baris `132-163`) sebelum disimpan dalam `DB::transaction()`.
  4. **Rumus Hitung, Penyimpanan Atomik, & Penguncian Nilai:**
     - Rumus di model `app/Models/RubricCriterion.php` baris `59-66`:
       `round(((float) $this->weight / 100.0) * ($percentage / 100.0) * $maxScore, 2)`
     - **Arti gampangnya:** `Nilai Kriteria = Bobot Kriteria (%) x Nilai Level (%) x Nilai Maks Tugas`.
     - **Contoh hitung konkret (biar langsung kebayang):** Misal **Nilai Maks Tugas = 100**, dengan 2 kriteria: **Fungsi (bobot 60%)** dan **Kerapian (bobot 40%)**.
       - Karena bobot Fungsi **60%**, jatah poin maksimalnya = `60` poin. Kalau dosen pilih level **"Baik" (`80%`)**, skor yang didapat = `80%` dari `60` = **`48` poin** (`0.6 x 0.8 x 100 = 48`).
       - Karena bobot Kerapian **40%**, jatah poin maksimalnya = `40` poin. Kalau dosen pilih level **"Sangat Baik" (`100%`)**, skornya = **`40` poin** (`0.4 x 1.0 x 100 = 40`).
       - Lalu dijumlahkan semua kriteria: **`48 + 40 = 88`** (nilai akhir mahasiswa). Jika suatu saat tugas punya `max_score = 50`, otomatis dikali `50` supaya skalanya pas.
     - Saat dosen menilai di `app/Http/Controllers/SubmissionController.php` baris `288-357`, hasil per kriteria (`RubricAssessment::upsert`) dan nilai akhir (`grades`) disimpan dalam satu `DB::transaction()` (kalau satu gagal, semua batal), lalu mengirim event `SubmissionGraded` ke queue notifikasi.
     - Agar nilai yang sudah terbit tidak kacau, `app/Models/Rubric.php` (`isAssessed()`, baris `57-65`) **mengunci** rubrik dari ubah atau hapus selama sudah dipakai menilai minimal satu mahasiswa.
* **Langkah Peragaan Detail:**
  1. Buka `database/migrations/2026_11_18_000001_create_rubrics_and_criteria_tables.php` -> tunjukkan 4 tabel rubrik berdiri terpisah di luar 8 tabel inti spesifikasi proyek.
  2. Buka `app/Http/Controllers/RubricController.php` baris `86-120` -> tunjukkan penolakan jika `$existingRubric->isAssessed()` (baris `87`) dan validasi total bobot wajib `100%` (baris `115-120`).
  3. Buka `app/Models/RubricCriterion.php` baris `59-66` & `app/Http/Controllers/SubmissionController.php` baris `326-357` -> tunjukkan rumus skor di model dan penyimpanan atomik `DB::transaction()` ke dua tabel sekaligus.
  4. Di browser **Dosen**, buka tugas yang sudah punya nilai rubrik -> klik **`Kelola Rubrik`** -> tunjukkan muncul banner peringatan kuning bahwa rubrik sudah dipakai menilai sehingga tidak bisa diubah sembarangan.
* **Kalimat ke Dosen:**
  *"Saya mempelajari fitur Rubrik Penilaian Bertingkat yang backend-nya ditulis Armansyah dan UI-nya disesuaikan Bella. Tabelnya terpisah di 4 tabel baru agar 8 tabel inti tetap bersih. Dosen membuat kriteria yang total bobotnya divalidasi tepat 100% di `RubricController`, skor tiap kriteria dihitung terpusat di `RubricCriterion::calculateScore()` dan disimpan bersamaan dengan `grades` lewat `DB::transaction` di `SubmissionController::grade()`, serta otomatis terkunci oleh `Rubric::isAssessed()` begitu sudah dipakai menilai."*

---

### 5. Tunjukkan bahwa tabel pembagian di README cocok dengan `git shortlog`.
* **Jawabannya:**
  Tabel pembagian pada bagian **Anggota** di `README.md` (baris `13-18`) cocok dengan riwayat `git shortlog` dan `git log` melalui 3 bukti: **(1) semua anggota punya riwayat commit nyata**, **(2) akun Git ganda/alias ditulis jujur**, dan **(3) isi commit serta berkas yang diubah di `git log` sesuai dengan modul yang diklaim tiap anggota di `README.md`**.
* **Tempat Peragaan:** `README.md` (baris `9-19`) & Terminal Git di folder `kampuslms-kelompok-02`.
* **Langkah Peragaan Detail (3 Langkah Mencocokkan `git shortlog` & `git log` dengan `README.md`):**
  1. **Buka `README.md` baris `9-19`** (di VS Code atau halaman GitHub), arahkan kursor ke tabel **Anggota** (kolom **Akun Git (`git shortlog`)** dan kolom **Bagian yang Dikerjakan**).
  2. **Langkah Cek 1 - Cocokkan Nama Akun & Jumlah Commit (`git shortlog`):**
     Jalankan di terminal:
     ```bash
     git shortlog -sne HEAD
     ```
     Tunjukkan langsung ke dosen baris demi baris (snapshot pasca `PR #89` sebelum commit penutup):
     - `98 chikoci` -> cocok dengan **Chiko Dhiva Pramana** (`chikoci`).
     - `52 + 21 BellaAlviana` & `1 lalacantiks` (`74` commit) -> cocok dengan **Bella Alviana** (`BellaAlviana (+ 1 commit awal lalacantiks)`).
     - `58 Armansyah` & `4 kuahtelor` (`62` commit) -> cocok dengan **Armansyah** (`Armansyah (+ 4 commit kuahtelor)`).
     - `40 Dawassss` & `22 DawwasErry` (`62` commit, email sama `dawwaserry66744@gmail.com`) -> cocok dengan **Dawwas Eryansyah Pratama** (`Dawassss (+ merge PR DawwasErry)`).
     *(Jika dosen tanya kenapa satu orang ada 2 nama: tunjukkan email/akun lokal vs akun GitHub-nya, dan semuanya sudah dijelaskan jujur di kolom `Akun Git` pada `README.md`).*
  3. **Langkah Cek 2 - Lihat Daftar Commit Lengkap per Anggota (Sesuai Semua Alias Git):**
     Pakai `-E` (regex) agar akun lokal & GitHub tiap orang tampil utuh dalam satu perintah, dan `--no-merges` agar commit coding asli tidak tertutup `"Merge pull request"`:
     ```bash
     # 1. Semua commit Chiko (chikoci)
     git log --no-merges --author="chikoci" --format="%h %ad %an: %s" --date=short

     # 2. Semua commit Bella (BellaAlviana + lalacantiks)
     git log --no-merges -E --author="BellaAlviana|lalacantiks" --format="%h %ad %an: %s" --date=short

     # 3. Semua commit & merge PR Dawwas (Dawassss + DawwasErry)
     git log -E --author="Dawassss|DawwasErry" --format="%h %ad %an: %s" --date=short

     # 4. Semua commit Armansyah (Armansyah + kuahtelor)
     git log --no-merges -E --author="Armansyah|kuahtelor" --format="%h %ad %an: %s" --date=short
     ```
     *(Tips: tambahkan `--stat` di ujung perintah jika ingin melihat daftar file yang berubah pada tiap commit. Untuk melihat commit coding Dawwas saja tanpa merge PR `DawwasErry`, tambahkan `--no-merges` pada perintah nomor 3).*
     Dari perintah di atas, langsung terlihat pesan commit masing-masing anggota:
     - Di `Armansyah` muncul `feat(rubric)`, `fix(rubric)`, `test(rubric)`, `feat(cache)`, `feat(security)` -> cocok dengan klaim **Rubrik Penilaian Bertingkat, Cache, & Security** di `README.md`.
     - Di `BellaAlviana` muncul `style(courses,materials)`, `perf(courses)`, `feat(submissions)`, `feat(grades)` -> cocok dengan klaim **Courses, Materials, & UI/UX Blade** di `README.md`.
     - Di `Dawassss` + `DawwasErry` muncul `feat(grades)`, `feat(courses)`, `feat(ui)`, `docs(minggu-15)` & merge PR -> cocok dengan klaim **Penilaian, Mobile UX, `integrasi.md`, `LaporanProyek.md`, & merge PR**.
     - Di `chikoci` muncul `feat(api)`, `feat(auth)`, `fix(deploy)`, `fix(users)`, `refactor(upload)`, `fix(ui)` -> cocok dengan klaim **Auth, REST API v1, Docker/Railway, N+1 User, & audit Minggu 15**.
  4. **Langkah Cek 3 - Cek Pemilik Kode per File Sesuai Pembagian Jobdesk di `README.md`:**
     Jalankan satu per satu perintah `git log --no-merges --format="%h %an: %s" -- <file>` ini untuk langsung melihat siapa pembuat dan pengubah tiap berkasnya:

     **A. Jobdesk Armansyah (Rubrik Penilaian Bertingkat, Security `UserPolicy`/`test-authz.sh`, Event, & Cache):**
     ```bash
     # 1. Backend & Test Rubrik Penilaian Bertingkat (Utama)
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/RubricController.php
     git log --no-merges --format="%h %an: %s" -- app/Models/Rubric.php
     git log --no-merges --format="%h %an: %s" -- app/Models/RubricCriterion.php
     git log --no-merges --format="%h %an: %s" -- app/Policies/RubricPolicy.php
     git log --no-merges --format="%h %an: %s" -- database/migrations/2026_11_18_000001_create_rubrics_and_criteria_tables.php
     git log --no-merges --format="%h %an: %s" -- tests/Feature/RubricTieredGradingTest.php

     # 2. Keamanan UserPolicy, Skrip test-authz.sh, Event SubmissionGraded, & Cache Dashboard
     git log --no-merges --format="%h %an: %s" -- app/Policies/UserPolicy.php
     git log --no-merges --format="%h %an: %s" -- scripts/test-authz.sh
     git log --no-merges --format="%h %an: %s" -- app/Events/SubmissionGraded.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/DashboardController.php
     git log --no-merges --format="%h %an: %s" -- app/Models/Assignment.php
     ```
     *(Bukti langsung: pada berkas Rubrik muncul commit awal `2133b85 Armansyah`, `326d0ce Armansyah`, `a7969af Armansyah`, `32aa77b Armansyah`; di `UserPolicy` muncul `d800a49 Armansyah`; di `SubmissionGraded` muncul `d2bd39f Armansyah`; di cache `DashboardController` & `Assignment` muncul `b9802ed Armansyah`).*

     **B. Jobdesk Chiko (Auth, REST API v1 Sanctum, N+1 User, Docker/Railway, & Perapian M15):**
     ```bash
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/AuthController.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/Api/AuthController.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/UserController.php
     git log --no-merges --format="%h %an: %s" -- docker/entrypoint.sh
     ```
     *(Bukti langsung: muncul `fc6c0be chikoci`, `f542fbd chikoci`, `33b396c chikoci`, `bd5029c chikoci`).*

     **C. Jobdesk Bella (Courses, Materials, Bell Notifikasi, Rekap Pengumpulan, & UI Rubrik):**
     ```bash
     git log --no-merges --format="%h %an: %s" -- app/Policies/CoursePolicy.php
     git log --no-merges --format="%h %an: %s" -- app/Policies/MaterialPolicy.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/MaterialController.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/CourseController.php
     git log --no-merges --format="%h %an: %s" -- resources/views/components/notification-bell.blade.php
     git log --no-merges --format="%h %an: %s" -- resources/views/courses/submissions.blade.php
     git log --no-merges --format="%h %an: %s" -- resources/views/rubrics/manage.blade.php
     ```
     *(Bukti langsung: muncul `ba77625 BellaAlviana`, `591fdc0 BellaAlviana`, `464bcc8 BellaAlviana`, `d13ae29 BellaAlviana`, `8a6d448 BellaAlviana`, serta UI Rubrik `aeaec82`, `74ec65a`, `b234b26`, `415bf97 BellaAlviana`).*

     **D. Jobdesk Dawwas (Tugas, Pengumpulan, Rekap Nilai, Error 419/500, UX Form/Password, Integrasi & Laporan):**
     ```bash
     git log --no-merges --format="%h %an: %s" -- app/Policies/AssignmentPolicy.php
     git log --no-merges --format="%h %an: %s" -- app/Policies/SubmissionPolicy.php
     git log --no-merges --format="%h %an: %s" -- app/Policies/GradePolicy.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/GradeController.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Controllers/SubmissionController.php
     git log --no-merges --format="%h %an: %s" -- app/Http/Middleware/PreventBackHistory.php
     git log --no-merges --format="%h %an: %s" -- resources/views/components/password-field.blade.php
     git log --no-merges --format="%h %an: %s" -- resources/views/errors/419.blade.php
     git log --no-merges --format="%h %an: %s" -- docs/integrasi.md
     git log --no-merges --format="%h %an: %s" -- docs/LaporanProyek.md
     ```
     *(Bukti langsung: muncul `0640f56 Dawassss`, `f17fb88 Dawassss`, `e7c2551 Dawassss`, `44ac7b9 Dawassss`, `07bf912 Dawassss`, `618246e Dawassss`, dan `e0291f0 Dawassss`).*
* **Kalimat ke Dosen:**
  *"Tabel pembagian di `README.md` cocok dengan `git shortlog` dan `git log` Pak/Bu. Saat kita jalankan `git shortlog -sne`, keempat anggota aktif berkontribusi dan alias akun yang berbeda antara lokal dan GitHub sudah kami tulis jujur. Kalau dicek per anggota dengan `git log --no-merges` atau per file, isi commit-nya juga persis cocok dengan modul yang tercantum di `README.md`."*

---

### 6. Seluruh test hijau? Tunjukkan keluaran CI terakhir.
* **Jawabannya:**
  Ya, seluruh **`113` test (`538` assertions)** di lokal maupun CI **GitHub Actions** berjalan hijau di atas **MySQL 8.0**, pemeriksaan gaya kode **Laravel Pint** lulus (`passed`), dan skrip audit otorisasi (`scripts/test-authz.sh`) lulus `28/28` di workflow CI.
* **Tempat Peragaan:** Terminal lokal, berkas `.github/workflows/ci.yml`, dan tab **Actions** di GitHub.
* **Langkah Peragaan Detail:**
  1. **Bukti di Terminal Lokal:** Jalankan di root proyek:
     ```bash
     php artisan test
     php vendor/bin/pint --test
     ```
     Tunjukkan ringkasan `Tests: 113 passed (538 assertions)` dan Pint `passed`.
  2. **Bukti Konfigurasi CI:** Buka `.github/workflows/ci.yml`, tunjukkan pipeline otomatis berjalan pada setiap `push` dan `pull_request` ke `main` dengan **service MySQL 8.0** dan **PHP 8.4**, menjalankan `migrate:fresh --seed --force`, `php artisan test`, serta `./scripts/test-authz.sh`.
  3. **Bukti Keluaran CI Terakhir di GitHub:**
     - Buka browser ke `https://github.com/chikoci/kampuslms-kelompok-02/actions`.
     - Klik workflow run **`CI - KampusLMS`** paling atas yang berikon **centang hijau** (hasil merge PR terbaru ke `main`).
     - Buka job **`laravel-tests`**, lalu klik langkah **`Execute Tests (PHPUnit)`** dan **`Start Server & Test Authorization Script`** untuk memperlihatkan log test & 28 cek IDOR/otorisasi semuanya lolos hijau.
     - *(Jika terlihat 1 anotasi kuning "Node.js 20 is deprecated" di runner summary, jelaskan itu hanya pemberitahuan sistem runner GitHub untuk versi `actions/checkout@v4`, bukan error aplikasi maupun test).*
* **Kalimat ke Dosen:**
  *"Seluruh 113 feature dan unit test kami hijau di lokal maupun CI GitHub Actions Pak/Bu, lengkap dengan Pint yang lulus dan skrip `test-authz.sh` yang ikut berjalan otomatis di atas container MySQL 8.0 setiap ada Pull Request ke `main`."*

