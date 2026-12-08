# Minggu 15
**NAMA:** Bella Alviana  
**NIM:** 10241015  

---

## 1. READ 

Sesuai ketentuan **Modul Minggu 15 Bagian 15.3 (`READ`)**, setiap anggota wajib memahami alur kode fitur yang **bukan** ia tulis sendiri sebagai bekal **Checkpoint Minggu 15 (poin 4)** dan evaluasi individu UAS. Karena fokus kontribusi saya berada pada modul Mata Kuliah, Materi Privat, Rekap Pengumpulan Kelas, serta penyelarasan antarmuka Blade/CSS, pada sesi READ ini saya mempelajari arsitektur backend fitur anggota lain yang paling penting dan saling terhubung.

### A. Fitur Utama yang Dipelajari: Backend Rubrik Penilaian Bertingkat (Fitur Diferensiasi)
* **Penulis Asli Kode Backend:** **Armansyah** *(migrasi 4 tabel baru, model `Rubric`, `RubricCriterion`, `RubricLevel`, `RubricAssessment`, `RubricController`, `RubricPolicy`, & `RubricTieredGradingTest`)*; sementara bagian saya adalah menyesuaikan antarmuka Blade dan responsivitasnya pada `PR #85`.
* **Fungsi Fitur:** Menyediakan sistem rubrik penilaian berbobot (total bobot seluruh kriteria wajib tepat `100%`) dengan beberapa tingkatan skor (`score_percentage` `0–100%`), menghitung nilai otomatis saat dosen menilai submission, dan mengunci rubrik begitu pernah dipakai menilai.

#### Alur Permintaan (*Request Flow*) dari Route ke Database
1. **Skema 4 Tabel Tambahan (di luar 8 tabel inti wajib):**
   * `rubrics` (berelasi *one-to-one* dengan `assignments` melalui `assignment_id` unik + `cascadeOnDelete`).
   * `rubric_criteria` (menyimpan kriteria penilaian, `weight` `decimal(5, 2)`, dan `order`).
   * `rubric_levels` (menyimpan pilihan tingkatan performa per kriteria beserta `score_percentage` dan `order`).
   * `rubric_assessments` (menyimpan level yang dipilih, `score_awarded`, dan catatan per kriteria untuk tiap submission, dikunci dengan indeks unik `['submission_id', 'rubric_criterion_id']`).
2. **Routing & Otorisasi ([`RubricPolicy.php`](../../app/Policies/RubricPolicy.php)):**
   * `GET /assignments/{assignment}/rubric` → `RubricController@manage`
   * `POST /assignments/{assignment}/rubric` → `RubricController@store`
   * `DELETE /assignments/{assignment}/rubric` → `RubricController@destroy`
   * Policy `manage()` (baris 47–58) dan `delete()` (baris 63–71) membatasi pengelolaan serta penghapusan rubrik hanya untuk `admin` atau `dosen` pengampu `$assignment->course->lecturer_id`. Sedangkan `view()` (baris 15–41) mengizinkan `admin`, dosen pengampu, dan mahasiswa yang terdaftar di kelas **selama** `$assignment->status !== 'draft'`.
3. **Validasi Bisnis & Penguncian Integritas ([`RubricController.php`](../../app/Http/Controllers/RubricController.php) & [`Rubric.php`](../../app/Models/Rubric.php)):**
   * **Penguncian rubrik sudah dinilai (`isAssessed()`):** Sebelum `store()` (baris 87–90) dan `destroy()` (baris 210–213) menyimpan atau menghapus rubrik, sistem memanggil [`Rubric::isAssessed()`](../../app/Models/Rubric.php#L57-L65) yang memeriksa apakah kriteria rubrik tersebut sudah pernah direferensikan di tabel `rubric_assessments`. Jika `true`, edit/hapus ditolak agar integritas nilai yang sudah terbit tidak berubah.
   * **Total bobot wajib `100%`:** Pada `store()` baris 115–120, jika `abs($totalWeight - 100.0) > 0.05`, penyimpanan ditolak dengan pesan error validasi.
   * **Perlindungan manipulasi ID lintas rubrik:** Pada `store()` baris 132–163, ID kriteria dan ID level yang datang dari request selalu dicocokkan terhadap `$existingCriteriaIds` dan `$existingLevelIds` milik rubrik target sebelum menjalankan `updateOrCreate()` di dalam `DB::transaction()`.
4. **Kalkulasi Skor & Integrasi Penilaian ([`RubricCriterion.php`](../../app/Models/RubricCriterion.php) & [`SubmissionController.php`](../../app/Http/Controllers/SubmissionController.php)):**
   * Rumus per kriteria dienkapsulasi di [`RubricCriterion::calculateScore()`](../../app/Models/RubricCriterion.php#L59-L66):
     `round(((float) $this->weight / 100.0) * ($percentage / 100.0) * $maxScore, 2)`
   * Saat dosen menilai menggunakan rubrik pada [`SubmissionController::grade()`](../../app/Http/Controllers/SubmissionController.php#L288-L361), controller menjumlahkan skor seluruh kriteria (dibatasi maksimal `$maxScore`), menyimpan rincian ke `RubricAssessment::upsert(...)` dan nilai akhir ke `$submission->grade()->updateOrCreate(...)` dalam satu `DB::transaction()`, lalu memicu `event(new SubmissionGraded($submission))`.
   * Jika nilai dihapus melalui `SubmissionController::destroyGrade()`, data `rubric_assessments` terkait ikut dihapus bersama `grade` sehingga rubrik otomatis terbuka kembali untuk diubah jika perlu.


### B. Fitur Kedua yang Dipelajari: REST API v1 (Sanctum) — Karya Chiko Dhiva Pramana
* Mempelajari [`routes/api.php`](../../routes/api.php) dan [`Api\AuthController.php`](../../app/Http/Controllers/Api/AuthController.php):
  1. Endpoint publik `POST /api/v1/auth/login` dilindungi `throttle:5,1`, memvalidasi `email` dan `password`, mengecek `Hash::check()`, dan menerbitkan token Sanctum (`createToken()`).
  2. Seluruh endpoint API terproteksi dibungkus middleware `['auth:sanctum', 'throttle:60,1']` dengan struktur respons terpaginasi dan penanganan error `401` `{ "message": "Unauthenticated." }` dalam format JSON (tidak di-redirect ke halaman HTML `/login`).

### C. Temuan READ & Status Penindaklanjutannya
1. Pada halaman detail tugas (`AssignmentController::show()`), relasi `submissions.assignment.course` masih berpotensi memicu *lazy loading* saat merender detail tugas → **Sudah diperbaiki** pada commit `415bf97`.
2. Tabel daftar pengumpulan dan matriks rekap nilai (`courses/submissions.blade.php`, `submissions/index.blade.php`, `grades/course.blade.php`) terlalu padat di layar ponsel → **Sudah disederhanakan** memakai `Assignment::short_title`, badge status tunggal, serta tabel ringkas *expandable* per mahasiswa pada commit `8a6d448` dan `07d5074`.

---

## 2. BREAK

Pengujian kondisi batas dan ketahanan (*stress/edge testing*) dijalankan sesuai daftar 8 skenario Modul 15.3 bersama tim dan didokumentasikan pada [`docs/integrasi.md`](../integrasi.md):

| # | Skenario yang Diuji | Hasil Pengamatan di Aplikasi & Produksi |
| :-: | :--- | :--- |
| 1 | Kondisi nol data (`0` pengguna, `0` MK, `0` notifikasi, `0` nilai) | Halaman menampilkan kartu *empty state* yang rapi dan informatif (`Belum Ada Notifikasi`, *empty state* Dashboard Admin, Detail MK, serta Rekap Nilai) tanpa error atau tampilan pecah. |
| 2 | MK tanpa mahasiswa / tanpa tugas → buka `/courses/{id}/grades` | Tidak terjadi *division by zero*. `GradeController::courseGrades()` menjaga penghitungan jika belum ada data dinilai dan view menampilkan pesan arahan per kondisi (`Kelola Peserta Kelas` atau `+ Buat Tugas Pertama`). |
| 3 | Tugas tenggat kemarin + `allow_late` aktif vs nonaktif | Saat `allow_late = true`, pengumpulan lewat tenggat konsisten ditandai `Terlambat` (`is_late = true`); saat `allow_late = false`, sistem menolak unggahan. |
| 4 | Judul tugas atau breadcrumb panjang | Breadcrumb diringkas menjadi `... ›` di layar kecil (`breadcrumb.blade.php`) dan judul tugas memakai `short_title` agar baris tabel tetap rapi. |
| 5 | Membuka aplikasi di layar HP (`<= 768px`) | Sempat terdeteksi *sticky header* terhalang `overflow-x: hidden`, jarak kartu kurang proporsional di `users/*` dan `courses/show`, serta tabel nilai melebar; seluruhnya sudah diperbaiki dan diverifikasi di `iOS Safari` & `Android Chrome`. |
| 6 | Akses `/dashboard` tanpa login, `/.env`, & akses lintas peran | Di server produksi Railway: `/dashboard` guest redirect `302` ke `/login`, `/.env` dan URL acak mengembalikan `404`, akses mahasiswa ke `/users` ditolak `403` kustom berbahasa Indonesia. |
| 7 | Konsistensi zona waktu & format tanggal | Distandarkan menggunakan `Asia/Makassar` (**WITA**) dan `Carbon::setLocale('id')`. |
| 8 | Queue worker tidak aktif saat pengumpulan/penilaian | Fitur utama tetap menyimpan data pengumpulan dan nilai ke database tanpa error 500; pekerjaan notifikasi tersimpan di tabel `jobs` untuk diproses ketika worker berjalan. |

---

