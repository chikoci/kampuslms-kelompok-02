# Catatan Praktikum Minggu 15: Integrasi Proyek dan Perapian Akhir

**Nama:** Armansyah  
**NIM:** 10241013  
**Kelompok:** 02 - KampusLMS  

---

## Target Utama Minggu 15
1. **Berhenti menambah fitur baru** — fokus merapikan, mengintegrasikan, dan mendokumentasikan proyek agar utuh.
2. **Membaca & memahami kode anggota lain** (bekal wajib Checkpoint 15 dan Interview UAS Minggu 16).
3. **Merapikan konsistensi aplikasi** (bahasa, *empty state*, halaman error `403/404/419/500`, kode mati, dan dokumentasi `README.md` + `docs/integrasi.md`).

---

## Bagian READ: Memahami Kode Anggota Lain (Wajib untuk Checkpoint 15)

Karena saya sudah menguasai bagian yang saya tulis sendiri (`UserPolicy`, anti-*privilege escalation*, dan backend Rubrik Penilaian Bertingkat), di Minggu 15 ini saya mempelajari **dua fitur yang ditulis oleh rekan kelompok saya**:

### 1. Fitur Utama yang Dipelajari: Autentikasi, Keamanan Sesi & REST API (Milik Chiko)
* **Lokasi File:**
  - `app/Http/Controllers/AuthController.php` (Login & Logout Web)
  - `app/Http/Controllers/Api/AuthController.php` (Login & Logout API Sanctum)
  - `app/Http/Middleware/EnsureUserHasRole.php` (Middleware pembatas `role:admin|dosen|mahasiswa`)
* **Cara Kerja Sederhana:**
  1. **Login Web (`AuthController::login`):** Memakai `RateLimiter::tooManyAttempts()` untuk membatasi percobaan gagal maksimal **5 kali** (anti *brute force*). Jika berhasil, memanggil `session()->regenerate()` untuk mencegah *session fixation* (pembajakan ID sesi lama).
  2. **Logout Web (`AuthController::logout`):** Memanggil `Auth::logout()`, `$request->session()->invalidate()`, dan `$request->session()->regenerateToken()` agar sesi dan token CSRF lama benar-benar mati.
  3. **API Sanctum (`Api\AuthController`):** Mengembalikan *Bearer Token* saat login, dan menghapus token aktif (`$request->user()->currentAccessToken()->delete()`) saat logout.

#### Ringkasan 1 Menit (Siap Ucap untuk Checkpoint 15 Poin 4):
> *"Saya mempelajari fitur Autentikasi & Keamanan Sesi yang ditulis oleh Chiko di `AuthController.php`. Saat user login, sistem lebih dulu mengecek `RateLimiter` agar tidak bisa di-brute force lebih dari 5 kali. Jika email dan password benar, Laravel langsung memanggil `session()->regenerate()` supaya ID sesi lama diganti yang baru (mencegah session fixation). Saat logout, sesi dihapus dengan `invalidate()` dan token CSRF di-reset dengan `regenerateToken()`. Untuk jalur API di `Api/AuthController.php`, autentikasinya memakai Laravel Sanctum Bearer Token."*

---

### 2. Fitur Kedua yang Dipelajari: Pengelolaan Materi Privat (Milik Bella)
* **Lokasi File:** `app/Http/Controllers/MaterialController.php` & `app/Policies/MaterialPolicy.php`
* **Cara Kerja Sederhana:**
  - Dosen bisa mengunggah materi dalam 3 bentuk: **Berkas** (`file`), **Tautan** (`link`), atau **Teks** (`text`).
  - Berkas fisik disimpan di disk privat `local` (`storage/app/private/materials/{course_id}`), **bukan** di `storage/app/public`.
  - Mahasiswa hanya bisa mengunduh lewat route `materials.download` setelah lolos pengecekan `Gate::authorize('download', $material)` di `MaterialPolicy` (memastikan mahasiswa benar-benar terdaftar di kelas tersebut).

---

### 3. Fitur Ketiga yang Dipelajari: Tugas, Pengumpulan Anti-IDOR & Penilaian (Milik Dawwas)
* **Lokasi File:**
  - `app/Http/Controllers/AssignmentController.php` & `app/Policies/AssignmentPolicy.php`
  - `app/Http/Controllers/SubmissionController.php` & `app/Policies/SubmissionPolicy.php`
  - `app/Http/Controllers/GradeController.php` & `app/Policies/GradePolicy.php`
* **Cara Kerja Sederhana:**
  - **Tugas & Pengumpulan:** Mahasiswa hanya bisa melihat tugas non-draft di kelas yang diikuti, dan berkas jawaban disimpan di disk privat `local` (`storage/app/private/submissions/{assignment_id}`).
  - **Anti-IDOR Unduhan:** Mahasiswa A ditolak (`403 Forbidden`) jika mencoba membuka atau mengunduh submission milik Mahasiswa B lewat `SubmissionPolicy::view()` dan `download()`.
  - **Penilaian & Rekap Nilai:** Hanya Dosen pengampu kelas terkait yang boleh memberi nilai (`GradePolicy::create()`), dan halaman rekap nilai (`/courses/{course}/grades` & `/my-grades`) sudah memakai eager loading agar bebas N+1.

---

### 3. Bagian yang Saya Jelaskan ke Rekan Kelompok
Pada sesi diskusi berpasangan, saya menjelaskan modul yang saya kerjakan agar seluruh tim juga memahaminya:
* **`UserPolicy.php` & Anti-Privilege Escalation:** Kolom `role` dikeluarkan dari `$fillable` di `User.php`, dan perubahan role hanya boleh lewat `Gate::allows('updateRole', $user)`.
* **Rubrik Penilaian Bertingkat:** Skema 4 tabel (`rubrics`, `rubric_criteria`, `rubric_levels`, `rubric_assessments`), rumus `RubricCriterion::calculateScore()`, penguncian rubrik via `Rubric::isAssessed()`, serta optimasi batch `RubricAssessment::upsert()`.

---

## Bagian FIX & BUILD: Daftar Perapian Akhir Minggu 15

Berikut ringkasan hal-hal yang dirapikan di repositori kelompok pada Minggu 15:
1. **Keamanan & Konsistensi Backend:**
   - Memvalidasi kepemilikan `id` kriteria/level di `RubricController::store()` agar tidak bisa disuntik `id` milik rubrik lain.
   - Menyelaraskan `Api\SubmissionController::grade()` agar hanya Dosen pengampu yang boleh menilai (`admin` ditolak `403`) dan ikut memicu `event(new SubmissionGraded($submission))`.
   - Menyatukan pengecekan error upload PHP (`UPLOAD_ERR_*`) ke trait `ValidatesUploadedFiles` untuk `SubmissionController` dan `MaterialController`.
2. **Tampilan Empty State, Halaman Error & Bahasa:**
   - Memastikan semua halaman daftar punya tampilan `@empty` yang jelas dan tombol aksi (tidak kosong polos saat data 0).
   - Menyamakan desain halaman error `403`, `404`, `419`, dan `500`.
   - Menyeragamkan istilah bahasa Indonesia di seluruh antarmuka (misal: *Diterbitkan*, *Draf*, *Ditutup*, *Administrator*).
3. **Pembersihan Kode & Dokumentasi:**
   - Menghapus route/view mati yang tidak terpakai (`users/create.blade.php`, `welcome.blade.php`).
   - Merapikan format kode dengan `./vendor/bin/pint --dirty` (hanya pada file yang diubah, bukan memformat ulang seluruh repo sekaligus).
   - Melengkapi `README.md` (termasuk tabel pembagian tugas jujur sesuai `git shortlog`), `docs/api.md`, `docs/debugging.md`, dan `docs/integrasi.md`.

---

## Bagian CHECKPOINT: Persiapan Wawancara Minggu 15 (Jawaban Termudah)

Gunakan poin-poin singkat di bawah ini agar mudah menjawab pertanyaan dosen saat pengecekan Checkpoint 15:

### 1. Tunjukkan hasil uji alur penuh di server produksi (`docs/integrasi.md`).
* **Jawaban Simpel:**  
  Buka `docs/integrasi.md` dan URL produksi (`https://kampuslms-kelompok-02.up.railway.app`). Jelaskan bahwa kami sudah menguji alur lengkap dari **Admin** buat mata kuliah & enroll mahasiswa $\rightarrow$ **Dosen** unggah materi & buat tugas $\rightarrow$ **Mahasiswa** terima notifikasi & kumpul tugas $\rightarrow$ **Dosen** nilai pakai rubrik $\rightarrow$ **Mahasiswa** cek nilai & notifikasi nilai masuk.

### 2. Tunjukkan halaman daftar saat datanya kosong (*empty state*) dan halaman error (`403` / `404`).
* **Jawaban Simpel:**  
  * **Empty state:** Jika data kosong (misal belum ada tugas/materi), sistem menampilkan pesan yang mengarahkan pengguna dan tombol aksi (bukan tabel kosong melompong).
  * **Error page:** Jika mengakses halaman yang dilarang (`403`) atau tidak ada (`404`), sistem menampilkan kartu error rapi dalam bahasa Indonesia dengan tombol kembali ke dashboard, tanpa membocorkan stack trace.

### 3. Apa saja yang dibersihkan pada tahap perapian kode?
* **Jawaban Simpel:**  
  1. Memastikan tidak ada `dd()`, `dump()`, atau `console.log` tertinggal.
  2. Menghapus route dan view mati yang tidak dipakai (seperti `welcome.blade.php` dan `users/create.blade.php`).
  3. Menyeragamkan istilah bahasa Indonesia di Blade dan memformat kode PHP menggunakan Laravel Pint (`--dirty`).

### 4. Jelaskan satu fitur yang BUKAN Anda tulis sendiri!
* **Jawaban Simpel:**  
  Gunakan **Ringkasan 1 Menit** di Bagian READ nomor 1 di atas (tentang **Autentikasi & Keamanan Sesi** di `AuthController.php` milik Chiko: `RateLimiter` 5x anti-brute force, `session()->regenerate()` anti-session fixation, dan `invalidate()` saat logout).

### 5. Apakah pembagian tugas di `README.md` sudah jujur dan cocok dengan `git shortlog`?
* **Jawaban Simpel:**  
  **Sudah.** Di `README.md`, masing-masing anggota (Chiko, Armansyah, Bella, Dawwas) tertulis sesuai modul nyata yang dikerjakan dan cocok dengan riwayat commit di `git shortlog -sn --all`.
* **Bukti Keluaran `git shortlog -sn --all`:**
  ```text
      96  chikoci          (Chiko Dhiva Pramana)
      60  BellaAlviana     (Bella Alviana)
      56  Armansyah        (Armansyah)
      39  Dawassss         (Dawwas Eryansyah Pratama - akun utama)
      20  DawwasErry       (Dawwas Eryansyah Pratama - alias lokal)
       4  kuahtelor        (alias pengujian awal)
       1  lalacantiks      (alias pengujian awal)
  ```
* **Bukti Commit Tugas Saya (`git log --author="Armansyah" --oneline`):**
  1. **Keamanan, `UserPolicy`, IDOR & CI (`d800a49`, `4d172bd`, `f9605bc`, `4bcb178`):** Implementasi `UserPolicy`, mitigasi *privilege escalation*, tabel IDOR (`docs/keamanan.md`), skrip `test-authz.sh`, dan konfigurasi CI GitHub Actions.
  2. **Pengujian File Privat & Queue Notifikasi (`c5e54c9`, `2065dae`, `dad814f`, `d2bd39f`, `ee734d1`):** `FileStorageTest`, `NotificationQueueTest`, event `SubmissionGraded`, serta perbaikan pemicu notifikasi penilaian.
  3. **Optimasi Caching Dashboard (`b9802ed`):** Caching metrik dashboard dan *auto-invalidation* pada model `Assignment`.
  4. **Fitur Diferensiasi Rubrik Penilaian Bertingkat (`2133b85`, `326d0ce`, `a7969af`, `32aa77b`):** Backend rubrik berbobot & *auto-calculation*, proteksi rubrik yang sudah dinilai dari *cascade delete*, optimasi batch `upsert()`, serta `RubricTieredGradingTest`.
  5. **Catatan Praktikum (`2b278f3`, `2faf8a6`, `965e237`, `a298d6d`, `e65459e`, `60529bd`, `500a542`):** Dokumentasi mingguan Minggu 3–13.
  *(Terlihat seluruh 4 anggota aktif berkontribusi secara nyata dan proporsional sesuai modulnya masing-masing).*

---

## Catatan Tambahan Minggu 16: Bekal Jawaban Bank Pertanyaan UAS (Interview Individu)

Berikut ringkasan jawaban paling inti dan mudah diingat untuk **Bank Pertanyaan Modul Minggu 16** (Sub-bab 16.1):

### A. Struktur Data
1. **Kenapa `course_user` punya unique composite (`course_id`, `user_id`)?**  
   * **Jawab:** Untuk mencegah satu mahasiswa didaftarkan dua kali di mata kuliah yang sama di level database. Tanpa constraint ini, kalau request enroll terkirim ganda, data peserta dobel akan merusak hitungan mahasiswa dan rekap nilai.
2. **Kenapa `lecturer_id` pakai `restrictOnDelete` sedangkan `materials.course_id` pakai `cascadeOnDelete`?**  
   * **Jawab:** `lecturer_id` memakai `restrictOnDelete` supaya akun dosen tidak bisa dihapus begitu saja jika masih mengajar mata kuliah aktif (melindungi riwayat kelas dan nilai). Sebaliknya, `materials.course_id` memakai `cascadeOnDelete` karena materi memang bagian dari mata kuliah tersebut—kalau mata kuliahnya dihapus, materinya ikut dibersihkan otomatis.
3. **Kenapa `grades.submission_id` harus `unique`, bukan index biasa?**  
   * **Jawab:** Karena relasi `Submission` dan `Grade` adalah *one-to-one* (1 pengumpulan tugas hanya boleh punya tepat 1 nilai aktif). Dengan `unique`, sistem bisa memakai `updateOrCreate()` saat dosen merevisi nilai tanpa menciptakan baris nilai kembar.

### B. Keamanan
1. **Apa yang mencegah Mahasiswa A membuka submission Mahasiswa B?**  
   * **Jawab:** `SubmissionPolicy::view()` dan `SubmissionPolicy::download()` yang dipanggil di `SubmissionController` lewat `Gate::authorize(...)`. Hanya admin, dosen pengampu mata kuliah tersebut, atau pemilik submission (`$user->id === $submission->user_id`) yang lolos; selain itu langsung ditolak **`403 Forbidden`**.
2. **Apa itu *Mass Assignment* & bagaimana mencegahnya?**  
   * **Jawab:** Celah ketika user menyisipkan input sensitif (seperti `role=admin`) lewat form/API (`curl`) dan langsung disimpan oleh `Model::create($request->all())`. Pencegahannya di `app/Models/User.php`: kolom `role` sengaja **dikeluarkan dari `$fillable`**, dan perubahan role hanya diproses jika lolos `Gate::allows('updateRole', $user)`.
3. **Kenapa `@can` di Blade tidak cukup?**  
   * **Jawab:** `@can` di Blade hanya menyembunyikan tombol di tampilan HTML. Penyerang tetap bisa menembak URL/endpoint aksi secara langsung lewat Postman atau `curl`. Karena itu benteng mutlaknya wajib `Gate::authorize()` di controller.
4. **Kenapa berkas submission tidak disimpan di `storage/app/public`?**  
   * **Jawab:** Folder `public` dapat diakses langsung oleh siapa saja yang menebak URL file tanpa melewati Laravel Policy. Kami menyimpannya di disk privat `local` (`storage/app/private/`) sehingga file hanya bisa diunduh lewat route controller yang memeriksa `SubmissionPolicy::download()`.
5. **Kenapa pesan gagal login dibuat seragam (`AuthController::login`)?**  
   * **Jawab:** Pesan `"Email atau password yang Anda masukkan salah"` mencegah serangan *User Enumeration*—supaya penyerang tidak tahu email mana saja yang terdaftar di kampus.
6. **Apa risiko `APP_DEBUG=true` di server produksi?**  
   * **Jawab:** Saat terjadi error 500, Laravel akan menampilkan halaman debug lengkap ke layar pengguna beserta isi `.env`, konfigurasi database, path server, dan cuplikan kode aplikasi.

### C. Performa
1. **Di halaman rekap nilai (`/courses/{course}/grades`), bagaimana cara mengurangi jumlah query-nya?**  
   * **Jawab:** `GradeController::courseGrades()` mempaginasi mahasiswa lalu mengambil `Submission` sekaligus dengan `whereIn('user_id', ...)` dan eager loading `with('grade')`. Jadi jumlah query-nya tetap terkendali (~11 query total) dan tidak bertambah meski jumlah mahasiswanya ratusan (bebas N+1).
2. **Apa beda `withCount('submissions')` dan `$assignment->submissions()->count()`?**  
   * **Jawab:** `withCount()` menghitung jumlah lewat 1 sub-query SQL di awal saat mengambil data induk (seperti di `CourseController::show()`), sedangkan `submissions()->count()` di dalam loop Blade mengeksekusi query `SELECT COUNT(*)` berulang kali untuk tiap baris tugas (N+1).
3. **Data apa yang sengaja TIDAK di-cache, dan kenapa?**  
   * **Jawab:** Hanya metrik agregat dashboard (`dashboard.admin.metrics` & `dashboard.dosen.{id}.metrics`) yang di-cache 10 menit. Data **antrean tugas belum dinilai (`pendingSubmissions`)**, **daftar pengumpulan terbaru**, dan **nilai (`grades`)** sengaja **tidak** di-cache karena harus *real-time* begitu mahasiswa upload atau dosen selesai menilai.

### D. Asinkron & Deployment
1. **Apa yang terjadi kalau queue worker mati?**  
   * **Jawab:** Fitur utama (simpan tugas/nilai) tetap berjalan normal, tetapi notifikasi tidak terkirim dan hanya menumpuk di tabel `jobs`. Cara mengeceknya lewat `php artisan queue:monitor` atau melihat penumpukan baris di tabel `jobs` / `failed_jobs`.
2. **Kenapa `php artisan queue:restart` wajib setelah deployment?**  
   * **Jawab:** Worker adalah proses long-running yang masih memegang kode PHP lama di memori. `queue:restart` memberi sinyal agar worker berhenti dengan aman setelah job selesai dan memuat ulang kode terbaru.
3. **Apa yang terjadi pada fungsi `env()` setelah menjalankan `php artisan config:cache`?**  
   * **Jawab:** Setelah `config:cache`, Laravel tidak lagi membaca file `.env`, sehingga pemanggilan `env()` langsung di controller/view akan selalu mengembalikan `null`. Solusinya, selalu baca konfigurasi melalui `config('...')`.

### E. Testing & Penggunaan AI
1. **Kenapa test jalur ditolak (403) lebih penting daripada jalur sukses?**  
   * **Jawab:** Kalau jalur sukses rusak (tombol tidak jalan), pengguna langsung melapor. Kalau otorisasi yang bocor, aplikasi terlihat lancar tapi data mahasiswa lain bisa dicuri diam-diam tanpa error.
2. **Contoh penggunaan AI yang pernah diperbaiki manual?**  
   * **Jawab:** Saat membangun fitur Rubrik Penilaian Bertingkat, AI membantu struktur awal controller, namun saya merefaktornya lagi: menambahkan guard `Rubric::isAssessed()` agar rubrik yang sudah dinilai tidak ter-*cascade delete*, mengganti loop `updateOrCreate()` di `SubmissionController::grade()` menjadi batch `RubricAssessment::upsert()`, serta memindahkan rumus bobot ke `RubricCriterion::calculateScore()` supaya controller tidak gemuk.
   * Selain itu, saat AI masih menyarankan pola Laravel lama (seperti `$this->authorize()` di controller yang tidak ada secara default di Laravel 12), saya menggantinya ke `Gate::authorize()` sesuai standar Laravel 12.
