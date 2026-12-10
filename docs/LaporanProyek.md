# LAPORAN PROYEK AKHIR
## Rancang Bangun Aplikasi *Learning Management System* Berbasis Web (**KampusLMS**)

| Identitas Proyek | Keterangan |
|---|---|
| **Mata Kuliah** | Pemrograman Web (`SI2514024` — 3 SKS) |
| **Kelompok** | Kelompok 02 |
| **Anggota Tim** | 1. Armansyah (`10241013`)<br>2. Bella Alviana (`10241015`)<br>3. Chiko Dhiva Pramana (`10241017`)<br>4. Dawwas Eryansyah Pratama (`10241019`) |
| **URL Produksi (Live)** | [https://kampuslms-kelompok-02.up.railway.app](https://kampuslms-kelompok-02.up.railway.app) |
| **Repositori GitHub** | `chikoci/kampuslms-kelompok-02` |
| **Teknologi Utama** | Laravel 12, PHP 8.4, MySQL 8.0, Blade Templates + Custom CSS (`public/css/style.css`), Laravel Sanctum, Database Queue, Docker (Railway), GitHub Actions |

---

## 1. Pendahuluan

### 1.1 Latar Belakang
Kebutuhan pengelolaan perkuliahan digital di perguruan tinggi menuntut adanya sistem pembelajaran daring yang terstruktur untuk mendistribusikan materi kuliah, mengelola penugasan, menerima pengumpulan berkas jawaban mahasiswa, memproses penilaian, serta menyampaikan notifikasi akademik secara cepat. *Learning Management System* (LMS) berskala besar seperti Moodle sering kali terasa terlalu berat, sulit dikustomisasi mengikuti kebutuhan alur akademik kampus, dan kurang praktis untuk dioperasikan secara ringan.

Sebagai jawaban atas kebutuhan tersebut pada proyek semester **KampusLMS**, dikembangkan aplikasi web LMS ringan berbasis **Laravel 12** dan **MySQL 8.0** yang berfokus pada alur inti perkuliahan dengan keamanan otorisasi berlapis, penyimpanan berkas privat, notifikasi berbasis antrean (*queue*), optimisasi kueri database, serta dukungan REST API.

### 1.2 Tujuan
1. Mengimplementasikan seluruh alur akademik inti perkuliahan (`F1`–`F10`) untuk tiga peran civitas akademika (**Administrator**, **Dosen Pengampu**, dan **Mahasiswa**) beserta fitur diferensiasi **Rubrik Penilaian Bertingkat**.
2. Menjamin keamanan aplikasi dari celah *Insecure Direct Object Reference* (IDOR), *privilege escalation*, *mass assignment*, *brute force*, dan kebocoran berkas privat maupun berkas konfigurasi server.
3. Menyediakan antarmuka web yang konsisten dalam **Bahasa Indonesia**, zona waktu baku **WITA (`Asia/Makassar`)**, informatif pada kondisi data kosong (*empty state*) maupun galat (*error state* `403`/`404`/`419`/`500`), serta responsif di layar desktop maupun ponsel.
4. Mengintegrasikan REST API `/api/v1` berbasis Laravel Sanctum, mengoptimalkan performa SQL bebas N+1, memvalidasi kualitas kode dengan pengujian otomatis di CI GitHub Actions, dan men-deploy sistem ke server produksi HTTPS.

### 1.3 Ruang Lingkup
Ruang lingkup proyek ini mengikuti kontrak **Bagian 2 Spesifikasi Proyek KampusLMS**:
- **10 Fitur Wajib (`F1`–`F10`):** Autentikasi & Sesi, Manajemen Pengguna, Mata Kuliah, Enrollment Peserta, Distribusi Materi Privat, Penugasan & Pengumpulan Tugas, Penilaian & Umpan Balik, Rekapitulasi Nilai, Notifikasi Asinkron via Queue, serta Dashboard Multi-Peran.
- **1 Fitur Diferensiasi Pilihan (#9):** **Rubrik Penilaian Bertingkat** dengan kriteria berbobot (total wajib `100%`), tingkatan performa (*tiered levels*), kalkulasi skor otomatis transaksional, serta penguncian integritas rubrik yang sudah dinilai.
- **Integrasi REST API (`/api/v1`):** 15 endpoint JSON terotentikasi Bearer Token (Sanctum) dengan pembungkusan API Resource dan *rate limiting*.
- **Batasan *Out of Scope*:** Sesuai kontrak spesifikasi Bagian 2.3, sistem tidak mencakup *video conference*, gerbang pembayaran, *chat realtime*, aplikasi mobile native, arsitektur mikroservis, maupun *multi-tenant*.

---

## 2. Analisis Kebutuhan

### 2.1 Peran Pengguna dan Matriks Hak Akses
Aplikasi membagi pengguna ke dalam tiga peran (`enum('admin', 'dosen', 'mahasiswa')`) sesuai **Bagian 3 Spesifikasi Proyek**:

| Aksi / Modul | Administrator | Dosen Pengampu | Mahasiswa |
|---|:---:|:---:|:---:|
| CRUD Pengguna & Ubah Peran | ✔ | ✘ | ✘ |
| CRUD Mata Kuliah | ✔ | ✘ (hanya edit MK sendiri) | ✘ |
| Kelola Peserta (*Enrollment*) | ✔ | ✔ (MK yang diampu) | ✘ |
| CRUD Materi Perkuliahan | ✔ | ✔ (MK yang diampu) | Lihat & Unduh (MK diikuti) |
| CRUD Tugas & Kelola Rubrik | ✔ | ✔ (MK yang diampu) | Lihat (Non-Draft pada MK diikuti) |
| Mengumpulkan Berkas Tugas | ✘ | ✘ | ✔ (MK diikuti, Non-Draft) |
| Memberi / Mengubah Nilai | ✘ *(hanya melihat; hapus nilai darurat: `GradePolicy@delete`)* | ✔ (MK yang diampu) | ✘ |
| Melihat Rekap Nilai & Submission | ✔ (Semua) | ✔ (MK yang diampu) | ✔ (Hanya milik sendiri) |

### 2.2 Kebutuhan Fungsional
1. **Autentikasi, Sesi, & Reset Kata Sandi (`F1`, `F2`):** Login berbasis sesi dengan regenerasi session ID (`session()->regenerate()`), pembatasan percobaan gagal login (*rate limit* 5 kali/menit), alur lupa/atur ulang kata sandi berbasis token, serta pendaftaran dan pengelolaan akun pengguna terpusat oleh Administrator.
2. **Mata Kuliah & Enrollment (`F3`, `F4`):** Pengelolaan data mata kuliah beserta dosen pengampunya, pembatasan daftar mata kuliah berdasarkan peran (*query scoping*), serta pendaftaran/pengeluaran mahasiswa dengan catatan waktu `enrolled_at`.
3. **Materi Perkuliahan Privat (`F5`):** Dukungan unggah dokumen (`pdf`, `pptx`, `docx` maksimal `20 MB`), tautan eksternal (`link`), maupun catatan teks (`text`), di mana berkas fisik disimpan pada disk privat `local` dan diunduh melalui rute terotorisasi.
4. **Penugasan, Pengumpulan, & Penilaian (`F6`, `F7`):** Pengelolaan tugas dengan status `draft`, `published`, dan `closed`, opsi `allow_late`, unggahan jawaban mahasiswa (`pdf`, `doc`, `docx` maksimal `5 MB` di web; maksimal `10 MB` di API), penghitungan keterlambatan (`is_late`) di sisi server, pengumpulan ulang (*upsert*) dengan pembersihan berkas fisik lama otomatis, serta pemberian nilai & umpan balik oleh dosen pengampu.
5. **Rekapitulasi Nilai (`F8`):** Matriks nilai kelas untuk dosen/admin dengan paginasi adaptif (`15`/`25`/`50`), serta transkrip **Nilai Saya** mahasiswa dengan rumus persentase berbobot nilai maksimal yang konsisten antar layar.
6. **Notifikasi Antrean & Dashboard (`F9`, `F10`):** Pengiriman notifikasi *in-app* berbasis Event & Listener berantrean (`ShouldQueue`) saat tugas diterbitkan atau nilai disimpan, dengan polling angka lonceng belum dibaca dan ringkasan metrik pada Dashboard masing-masing peran.
7. **Rubrik Penilaian Bertingkat (Diferensiasi):** Penyusunan kriteria dan level skor pada tugas tertentu, perhitungan skor otomatis di `RubricCriterion::calculateScore()`, serta rincian evaluasi rubrik bagi mahasiswa pemilik submission.

### 2.3 Kebutuhan Non-Fungsional & Batasan Sistem
- **Lingkungan Runtime Wajib:** PHP `8.4`, Laravel `12.x`, MySQL `8.0` (produksi & CI), dengan ekstensi wajib `pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`, `zip`, dan `intl`.
- **Keamanan Produksi:** `APP_DEBUG=false`, `.env` dan `storage/logs/laravel.log` tidak dapat diakses publik (`404`), berkas unggahan tidak berada di `storage/app/public`, serta seluruh rute dan API terproteksi dari IDOR.
- **Konsistensi Tampilan & Bahasa:** Antarmuka menggunakan Bahasa Indonesia, zona waktu **WITA (`Asia/Makassar`)**, `Carbon::setLocale('id')`, halaman error kustom (`403`, `404`, `419`, `500`), serta tata letak responsif untuk smartphone (`<= 768px`).

---

## 3. Perancangan

### 3.1 Entity Relationship Diagram (ERD) & Skema Database

Perancangan basis data KampusLMS berlandaskan penuh pada kontrak **Bagian 4 Spesifikasi Proyek (`01-spesifikasi-proyek-kampuslms.md`)** yang terdiri atas **8 tabel inti wajib** (`users`, `courses`, `course_user`, `materials`, `assignments`, `submissions`, `grades`, dan `notifications`), kemudian diperluas tanpa mengubah kontrak dasar melalui **4 tabel baru Fitur Diferensiasi** (`rubrics`, `rubric_criteria`, `rubric_levels`, `rubric_assessments`), **8 tabel infrastruktur Laravel/Sanctum**, serta migrasi perluasan index/enum yang terdokumentasi di `database/migrations/`.

#### 3.1.1 ERD Skema Inti Wajib (Sesuai Modul Bagian 4.1 — 8 Tabel)
Diagram di bawah diselaraskan langsung dengan spesifikasi **Bagian 4.1 Modul KampusLMS** beserta seluruh entitas, atribut, kunci, dan label relasinya (termasuk entitas `notifications`):

![ERD Skema Inti Wajib — 8 Tabel (Sesuai Modul Bagian 4.1)](img/erd-inti-modul.png)

<details>
<summary>Lihat kode sumber diagram Mermaid (Skema Inti Wajib 8 Tabel)</summary>

```mermaid
erDiagram
    users ||--o{ course_user : "terdaftar"
    users ||--o{ courses : "mengajar"
    users ||--o{ submissions : "mengumpulkan"
    users ||--o{ materials : "mengunggah"
    users ||--o{ notifications : "menerima"

    courses ||--o{ course_user : "punya peserta"
    courses ||--o{ materials : "punya"
    courses ||--o{ assignments : "punya"

    assignments ||--o{ submissions : "dikumpulkan"
    submissions ||--o| grades : "dinilai"
    users ||--o{ grades : "memberi nilai"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin|dosen|mahasiswa"
        string nim_nip UK "nullable"
        timestamp email_verified_at
        timestamps created_updated
        softdeletes deleted_at
    }

    courses {
        bigint id PK
        string code UK "contoh SI2514024"
        string name
        text description
        tinyint sks
        bigint lecturer_id FK "users.id"
        enum status "draft|active|archived"
        timestamps created_updated
    }

    course_user {
        bigint id PK
        bigint course_id FK
        bigint user_id FK
        timestamp enrolled_at
        timestamps created_updated
    }

    materials {
        bigint id PK
        bigint course_id FK
        bigint uploaded_by FK "users.id"
        string title
        text description
        enum type "file|link"
        string file_path "nullable"
        string original_name "nullable"
        unsignedbigint file_size "nullable"
        string mime_type "nullable"
        string external_url "nullable"
        timestamps created_updated
    }

    assignments {
        bigint id PK
        bigint course_id FK
        bigint created_by FK "users.id"
        string title
        text instructions
        datetime due_at
        unsignedtinyint max_score "default 100"
        boolean allow_late "default true"
        enum status "draft|published"
        timestamps created_updated
    }

    submissions {
        bigint id PK
        bigint assignment_id FK
        bigint user_id FK
        string file_path
        string original_name
        unsignedbigint file_size
        text note "nullable"
        datetime submitted_at
        boolean is_late "default false"
        timestamps created_updated
    }

    grades {
        bigint id PK
        bigint submission_id FK "unique - 1 submission 1 nilai"
        bigint graded_by FK "users.id"
        decimal score
        text feedback "nullable"
        datetime graded_at
        timestamps created_updated
    }

    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
        timestamps created_updated
    }
```

</details>

#### 3.1.2 Perluasan Skema Proyek (4 Tabel Fitur Diferensiasi & Penyelarasan Kode)
Sesuai aturan spesifikasi Bagian 2.2 bahwa fitur diferensiasi **wajib menambah tabel baru tanpa merusak skema inti Bagian 4**, Fitur Diferensiasi **#9 (Rubrik Penilaian Bertingkat)** diimplementasikan lewat migrasi `2026_11_18_000001_create_rubrics_and_criteria_tables.php` dengan 4 tabel terpisah yang terhubung ke `assignments` dan `submissions`:

![ERD Perluasan Fitur Diferensiasi — Rubrik Penilaian Bertingkat (4 Tabel Baru)](img/erd-diferensiasi-rubrik.png)

<details>
<summary>Lihat kode sumber diagram Mermaid (Perluasan Fitur Diferensiasi Rubrik)</summary>

```mermaid
erDiagram
    assignments ||--o| rubrics : "memiliki rubrik"
    assignments ||--o{ submissions : "dikumpulkan"
    rubrics ||--o{ rubric_criteria : "terdiri dari"
    rubric_criteria ||--o{ rubric_levels : "memiliki level"
    submissions ||--o{ rubric_assessments : "dinilai per kriteria"
    rubric_criteria ||--o{ rubric_assessments : "dievaluasi"
    rubric_levels ||--o{ rubric_assessments : "dipilih opsional"

    assignments {
        bigint id PK
        bigint course_id FK
        bigint created_by FK "users.id"
        string title
        unsignedtinyint max_score "default 100"
        enum status "draft|published|closed - ekstensi"
    }

    submissions {
        bigint id PK
        bigint assignment_id FK
        bigint user_id FK
        datetime submitted_at
    }

    rubrics {
        bigint id PK
        bigint assignment_id FK "unique, cascadeOnDelete"
        string title
        text description "nullable"
        timestamps created_updated
    }

    rubric_criteria {
        bigint id PK
        bigint rubric_id FK "cascadeOnDelete"
        string title
        text description "nullable"
        decimal weight "5,2 - total wajib 100 persen"
        unsignedsmallint order "default 0"
        timestamps created_updated
    }

    rubric_levels {
        bigint id PK
        bigint rubric_criterion_id FK "cascadeOnDelete"
        string title
        text description "nullable"
        decimal score_percentage "5,2"
        unsignedsmallint order "default 0"
        timestamps created_updated
    }

    rubric_assessments {
        bigint id PK
        bigint submission_id FK "cascadeOnDelete"
        bigint rubric_criterion_id FK "cascadeOnDelete"
        bigint rubric_level_id FK "nullable, nullOnDelete"
        decimal score_awarded "8,2"
        text feedback "nullable"
        timestamps created_updated
    }
```

</details>

**Penyelarasan antara Baseline Modul vs Ekstensi Migrasi Kode (Total 20 Tabel pada 15 Berkas Migrasi):**
1. **Tabel Inti yang Diperluas Tanpa Mengubah Migrasi Awal (`2026_09_14_*`):**
   - `materials.type` pada migrasi awal identik dengan modul (`enum('file', 'link')`), kemudian diperluas di `2026_10_21_000001_add_text_type_to_materials_table.php` menjadi `ENUM('file', 'link', 'text')` (khusus driver MySQL) untuk mendukung materi catatan teks tanpa berkas.
   - `assignments.status` pada migrasi awal identik dengan modul (`enum('draft', 'published')`), kemudian diperluas di `2026_12_02_000001_add_closed_status_to_assignments_table.php` menjadi `ENUM('draft', 'published', 'closed')` (khusus driver MySQL) untuk penutupan tugas eksplisit.
   - `users` menyertakan kolom `remember_token` (`$table->rememberToken()`) untuk fitur sesi ingat saya; `assignments.created_by` terhubung ke `users.id` (`restrictOnDelete`, relasi Eloquent `Assignment::creator()`); `courses.description` dan `materials.description` dibuat `nullable()` agar deskripsi opsional pada formulir tetap aman disimpan.
2. **8 Tabel Infrastruktur Laravel & Sanctum:**
   - Autentikasi & Sesi (`0001_01_01_000000`): `password_reset_tokens`, `sessions`.
   - Cache (`0001_01_01_000001`): `cache`, `cache_locks`.
   - Antrean Queue Database (`0001_01_01_000002`): `jobs`, `job_batches`, `failed_jobs`.
   - REST API Token (`2026_10_06_115730`): `personal_access_tokens` (Laravel Sanctum).

#### 3.1.3 Constraint, Index Wajib (Modul Bagian 4.2), & Migrasi Penting
Seluruh **15 berkas migrasi** bersifat *reversible* (memiliki method `up()` dan `down()`):

| Tabel | Ketentuan Constraint & Index (Modul Bagian 4.2 + Tambahan Proyek) |
|---|---|
| `users` | `email` unique; `nim_nip` unique nullable; **index** pada `role` |
| `courses` | `code` unique; FK `lecturer_id` → `users.id` (`restrictOnDelete`); **index tambahan** `courses_lecturer_status_idx` (`lecturer_id`, `status`) |
| `course_user` | **unique composite** (`course_id`, `user_id`) anti-enroll ganda; FK `course_id` & `user_id` (`cascadeOnDelete`); `enrolled_at` default `useCurrent()` |
| `materials` | FK `course_id` (`cascadeOnDelete`) + **index** `course_id`; FK `uploaded_by` → `users.id` (`restrictOnDelete`) |
| `assignments` | FK `course_id` (`cascadeOnDelete`); FK `created_by` → `users.id` (`restrictOnDelete`); **index wajib** (`course_id`, `due_at`); **index tambahan** `assignments_course_status_due_idx` (`course_id`, `status`, `due_at`) |
| `submissions` | **unique composite** (`assignment_id`, `user_id`) memastikan 1 mahasiswa 1 submission aktif; FK `assignment_id` & `user_id` (`cascadeOnDelete`) |
| `grades` | `submission_id` **unique** (relasi *one-to-one*, `cascadeOnDelete`); FK `graded_by` → `users.id` (`restrictOnDelete`); `score` `decimal(5, 2)` |
| `notifications` | Primary key `uuid('id')`; `morphs('notifiable')` membuat `notifiable_type`, `notifiable_id`, dan index kompositnya |
| `rubrics` & turunannya | `rubrics.assignment_id` **unique** (`cascadeOnDelete`); `rubric_assessments` memiliki **unique composite** `sub_criterion_unique` (`submission_id`, `rubric_criterion_id`) dan `rubric_level_id` (`nullOnDelete`) |

#### 3.1.4 Relasi Eloquent Wajib (Modul Bagian 4.3) & Relasi Model Proyek
Seluruh method relasi yang diwajibkan **Bagian 4.3 Spesifikasi Proyek** telah terimplementasi persis namanya pada model terkait, lengkap dengan `->withPivot('enrolled_at')->withTimestamps()` pada relasi *many-to-many*:

| Model | Relasi Wajib Modul (Bagian 4.3) | Relasi Tambahan Proyek |
|---|---|---|
| `User` | `taughtCourses()` (`hasMany Course`), `courses()` (`belongsToMany Course` + `withPivot('enrolled_at')`), `submissions()` (`hasMany Submission`), `gradesGiven()` (`hasMany Grade`) | Menggunakan trait `Notifiable` & `HasApiTokens` (relasi bawaan `notifications()`, `tokens()`) |
| `Course` | `lecturer()` (`belongsTo User`), `students()` (`belongsToMany User` + `withPivot('enrolled_at')`), `materials()` (`hasMany Material`), `assignments()` (`hasMany Assignment`) | — |
| `Material` | — | `course()` (`belongsTo Course`), `uploader()` (`belongsTo User`, `uploaded_by`) |
| `Assignment` | `course()` (`belongsTo Course`), `submissions()` (`hasMany Submission`), `grades()` (`hasManyThrough Grade, Submission`) | `creator()` (`belongsTo User`, `created_by`), `rubric()` (`hasOne Rubric`) |
| `Submission` | `assignment()` (`belongsTo Assignment`), `student()` (`belongsTo User`, `user_id`), `grade()` (`hasOne Grade`) | `rubricAssessments()` (`hasMany RubricAssessment`) |
| `Grade` | `submission()` (`belongsTo Submission`), `grader()` (`belongsTo User`, `graded_by`) | — |
| `Rubric`, `RubricCriterion`, `RubricLevel`, `RubricAssessment` | *(Tabel baru Fitur Diferensiasi #9)* | `Rubric::assignment()` & `criteria()`; `RubricCriterion::rubric()`, `levels()`, `assessments()`; `RubricLevel::criterion()`; `RubricAssessment::submission()`, `criterion()`, `level()` |

### 3.2 Struktur Route Aplikasi (Total 75 Route Aktif)
Berdasarkan keluaran aktual `php artisan route:list --except-vendor`, seluruh rute aplikasi terbagi sebagai berikut:

| Kelompok Route | Rute / Prefix Utama | Middleware | Controller Terkait |
|---|---|---|---|
| **Publik & Info** | `GET /`, `GET /tentang` | Web | Closure redirect & `TentangController@index` |
| **Autentikasi & Reset Sandi** | `GET/POST /login`, `GET/POST /forgot-password`, `GET /reset-password/{token}`, `POST /reset-password` | `guest` | `AuthController`, `PasswordResetController` |
| **Keluar & Dashboard** | `POST /logout`, `GET /dashboard` | `auth` | `AuthController@logout`, `DashboardController@index` |
| **Registrasi & Manajemen Pengguna** | `GET/POST /register`, `GET/PUT/DELETE /users/*` | `auth` + `UserPolicy` | `AuthController`, `UserController` |
| **Mata Kuliah & Enrollment** | `Resource /courses`, `POST /courses/{course}/enroll`, `DELETE /courses/{course}/unenroll/{student}` | `auth` + `CoursePolicy` | `CourseController` |
| **Materi Perkuliahan** | `courses.materials` (*shallow resource*), `GET /materials/{material}/download` | `auth` + `scopeBindings()` + `MaterialPolicy` | `MaterialController` |
| **Tugas & Rubrik Bertingkat** | `courses.assignments` (*shallow*), `GET/POST/DELETE /assignments/{assignment}/rubric` | `auth` + `scopeBindings()` + `AssignmentPolicy`, `RubricPolicy` | `AssignmentController`, `RubricController` |
| **Pengumpulan & Penilaian** | `GET /courses/{course}/submissions`, `GET/POST /assignments/{assignment}/submissions`, `GET/DELETE /submissions/{submission}`, `GET /download`, `POST/DELETE /grades` | `auth` + `SubmissionPolicy`, `GradePolicy` | `SubmissionController` |
| **Rekap Nilai** | `GET /courses/{course}/grades`, `GET /my-grades` | `auth` (+ `role:mahasiswa` pada `/my-grades`) | `GradeController` |
| **Notifikasi** | `GET /notifications`, `/notifications/unread-count`, `POST /{id}/read`, `POST /read-all`, `DELETE /{id}` | `auth` | `NotificationController` |
| **REST API v1** | Prefix `/api/v1/*` (15 endpoint kontrak + 1 detail submission; 16 route) | `throttle:5,1` (login) / `auth:sanctum` + `throttle:60,1` | Namespace `App\Http\Controllers\Api\*` |

### 3.3 Kontrak REST API (`/api/v1`)
Mengacu pada **Bagian 5 Spesifikasi Proyek** dan `docs/api.md`, respons data entitas API dibungkus dengan **API Resource** (`UserResource`, `CourseResource`, `MaterialResource`, `AssignmentResource`, `SubmissionResource`, `GradeResource`, `NotificationResource`), sementara endpoint login/logout mengembalikan JSON token/pesan terstruktur:

| Method | Endpoint | Akses & Aturan | Keterangan Penting |
|---|---|---|---|
| `POST` | `/api/v1/auth/login` | Publik (`throttle:5,1`) | Validasi kredensial, terbitkan token Sanctum, pesan error seragam `422` |
| `POST` | `/api/v1/auth/logout` | `auth:sanctum` | Menghapus `currentAccessToken()` |
| `GET` | `/api/v1/me` | `auth:sanctum` | Profil + peran pengguna login |
| `GET` | `/api/v1/courses` | `auth:sanctum` (Scoped) | Dosen: MK diajar; Mahasiswa: MK diikuti; Admin: semua MK (`meta` pagination) |
| `GET` | `/api/v1/courses/{id}` | `auth:sanctum` + Scope | Detail mata kuliah + counter `materials`, `assignments`, `students` |
| `GET` | `/api/v1/courses/{id}/materials` | `auth:sanctum` + Scope | Daftar materi terpaginasi pada MK terkait |
| `GET` | `/api/v1/courses/{id}/assignments` | `auth:sanctum` + Scope | Mendukung `?status=` & `?page=`; mahasiswa dapat melihat `published` dan `closed`, bukan `draft` |
| `POST` | `/api/v1/assignments` | Dosen pengampu / Admin | Membuat tugas baru (`201 Created`) |
| `PUT/PATCH` | `/api/v1/assignments/{id}` | Dosen pengampu / Admin | Memperbarui tugas (`200 OK`) |
| `DELETE` | `/api/v1/assignments/{id}` | Dosen pengampu / Admin | Menghapus tugas (`204 No Content`) |
| `GET` | `/api/v1/assignments/{id}/submissions` | Dosen pengampu / Admin | Daftar pengumpulan tugas beserta relasi mahasiswa & nilai |
| `POST` | `/api/v1/assignments/{id}/submissions` | Mahasiswa terdaftar | Unggah berkas *multipart* (`201 Created`) |
| `GET` | `/api/v1/submissions/{id}` | Pemilik / Dosen pengampu / Admin | Detail satu submission & nilai *(endpoint pelengkap)* |
| `PUT` | `/api/v1/submissions/{id}/grade` | **Khusus Dosen Pengampu** | *Upsert* via `updateOrCreate` (`201` baru / `200` update), memicu `SubmissionGraded`, admin ditolak `403` |
| `GET` | `/api/v1/notifications` | `auth:sanctum` | Daftar notifikasi milik user login |
| `POST` | `/api/v1/notifications/{id}/read` | `auth:sanctum` (Pemilik) | Menandai notifikasi milik sendiri sebagai terbaca |

**Format Response Standar:**
- Koleksi terpaginasi: `{ "data": [...], "meta": { "current_page": 1, "last_page": ..., "total": ... } }`
- Data tunggal: `{ "data": { ... } }`
- Error Otorisasi (`403`): `{ "message": "Anda tidak memiliki akses ke sumber daya ini." }`
- Error Tanpa Token (`401`): `{ "message": "Unauthenticated." }` (ditangani eksplisit pada `bootstrap/app.php`)
- Error Validasi (`422`): `{ "message": "...", "errors": { ... } }`

---

## 4. Implementasi

### 4.1 Pilihan Jalur Frontend & Arsitektur Komponen
Sesuai ketentuan **Bagian 6 Spesifikasi Proyek**, kelompok memutuskan untuk **konsisten menggunakan jalur (a) Blade Templates** dari Minggu 1 hingga Minggu 16, dengan styling antarmuka terpusat pada `public/css/style.css` (selaras untuk seluruh perangkat tanpa memerlukan langkah build frontend saat deploy container; sementara `vite` dan `@tailwindcss/vite` pada `package.json` hanya dipertahankan sebagai *scaffold* bawaan proyek Laravel).
- **Alasan Keputusan:** Mempertahankan Blade server-rendered memungkinkan tim memfokuskan waktu pada keandalan arsitektur backend Laravel (Policy, Query Scoping, Queue asinkron, optimisasi SQL, API Sanctum) serta pengujian otomatis menyeluruh tanpa risiko kerumitan sinkronisasi state SPA di akhir semester.
- **Modularisasi Tampilan:** Tata letak utama dipusatkan pada komponen `<x-layout>`, `<x-breadcrumb>`, dan `<x-notification-bell>` (polling `/notifications/unread-count`), sehingga perubahan header, pesan flash berbentuk *floating toast* interaktif (`#flashToastStack`), dan navigasi otomatis berlaku merata ke seluruh halaman.

### 4.2 Keputusan Teknis Penting Beserta Alasannya
1. **Otorisasi Eksplisit via `Gate::authorize()` dan Middleware `EnsureUserHasRole`:**  
   Pada Laravel 12, trait `AuthorizesRequests` tidak lagi disertakan secara bawaan di `Controller.php`. Oleh karena itu, setiap method controller memanggil `Gate::authorize(...)` secara eksplisit dengan 7 berkas Policy (`UserPolicy`, `CoursePolicy`, `MaterialPolicy`, `AssignmentPolicy`, `SubmissionPolicy`, `GradePolicy`, `RubricPolicy`). Untuk jalur `/my-grades`, perlindungan diperkuat ganda dengan middleware alias `'role:mahasiswa'` (`EnsureUserHasRole`) dan pengecekan `abort_unless` di `GradeController::studentGrades()`.
2. **Sentralisasi Validasi Error Unggahan PHP (`Concerns\ValidatesUploadedFiles`):**  
   *Keputusan & Alasan:* Sebelumnya, logika pengecekan error unggahan tingkat PHP (`UPLOAD_ERR_NO_FILE`, `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_PARTIAL`, `UPLOAD_ERR_CANT_WRITE`) tersebar duplikat di `MaterialController` dan `SubmissionController`, sementara `MaterialController::update()` sempat belum menanganinya. Mengekstrak logika ini ke trait `app/Http/Controllers/Concerns/ValidatesUploadedFiles.php` menghilangkan duplikasi sekaligus menyeragamkan pesan gagal unggah di semua formulir file.
3. **Penyimpanan Privat `local` untuk Materi dan Jawaban Tugas:**  
   *Keputusan & Alasan:* Seluruh unggahan disimpan di `storage/app/private/materials/{course_id}` dan `storage/app/private/submissions/{assignment_id}` menggunakan nama berkas acak dari `$file->store(..., 'local')`. Tujuannya agar berkas tidak dapat ditebak lewat URL publik `/storage/...` dan hanya dapat diakses melalui endpoint controller terproteksi Policy. Saat mahasiswa mengunggah ulang atau menghapus submission, berkas fisik lama otomatis dihapus agar disk server tidak penuh oleh berkas yatim.
4. **Arsitektur Notifikasi Asinkron yang Aman (*Safe Payload & Failure Logging*):**  
   *Keputusan & Alasan:* Publikasi tugas dan pemberian nilai tidak mengirim notifikasi secara sinkron di controller utama melainkan lewat Event (`AssignmentPublished`, `SubmissionGraded`) yang didengarkan Listener bertipe `ShouldQueue` (`SendAssignmentNotification`, `SendGradeNotification`, dengan `$tries = 3`, `$backoff = 10`). Payload notifikasi `SubmissionGradedNotification` **sengaja tidak menyimpan `score` dan `feedback`** ke tabel `notifications` melainkan hanya mengarahkan mahasiswa ke URL detail terproteksi Policy agar nilai tidak bocor. Selain itu, method `failed(SubmissionGraded $event, \Throwable $exception)` mencatat `submission_id` secara akurat jika job gagal diproses worker.
5. **Fitur Diferensiasi: Rubrik Penilaian Bertingkat dengan Penguncian Integritas:**  
   *Keputusan & Alasan:* Seluruh struktur rubrik diletakkan pada 4 tabel baru agar kontrak skema 8 tabel inti tetap bersih. Validasi di `RubricController::store()` memastikan total bobot kriteria tepat `100%` (toleransi `0.05`) serta memverifikasi ID kriteria/level benar-benar milik rubrik terkait sebelum `updateOrCreate()` untuk mencegah manipulasi ID antar-rubrik. Perhitungan nilai dieksekusi satu sumber di model `RubricCriterion::calculateScore()` dalam transaksi atomik `DB::transaction()` bersama `RubricAssessment::upsert` dan `Grade::updateOrCreate`. Begitu rubrik dipakai menilai (`Rubric::isAssessed()`), rubrik otomatis dikunci dari edit/hapus (dan baru terbuka lagi jika seluruh nilai dihapus melalui `SubmissionController::destroyGrade()`).
6. **Penyelarasan Rumus Nilai Akhir & Konsistensi Web-API:**  
   *Keputusan & Alasan:* Pada audit integrasi Minggu 15, ditemukan perbedaan rumus rata-rata di `GradeController::courseGrades()` (rata-rata aritmetika skor mentah) vs `grades/student.blade.php` (`(totalAchievedScore / totalMaxPossibleScore) * 100`), serta perbedaan otorisasi `Api\SubmissionController::grade()` yang sebelumnya mengizinkan Admin menilai. Keduanya diselaraskan di `8b5c877` dan `2f09f52` sehingga aturan bisnis antara layar Dosen, Mahasiswa, Web, dan API konsisten 100%.
7. **Pencegahan N+1, Composite Index, dan Strategi Caching Selektif:**  
   - `Model::preventLazyLoading(! app()->isProduction())` diaktifkan di `AppServiceProvider::boot()` sehingga setiap kueri lazy loading langsung terdeteksi sejak development dan CI testing.
   - Menggunakan eager loading bertingkat (`with(['lecturer', 'materials.course', 'assignments.course'])` pada `CourseController::show()` serta `submissions.assignment.course` pada `AssignmentController::show()`), `withCount('submissions')`, paginasi adaptif (`15`/`25`/`50`) di `GradeController::courseGrades()` dan `SubmissionController::index()` disertai pembatasan lookup `whereIn('user_id', ...)`, dan pengurutan SQL `orderByDesc(Submission::selectRaw('1')...)`.
   - `Cache::remember(..., 10 menit)` hanya diterapkan pada metrik agregat statis (`dashboard.admin.metrics` & `dashboard.dosen.{id}.metrics`) lengkap dengan invalidasi otomatis di `Assignment::booted()`; sedangkan status pengumpulan mahasiswa, daftar pending penilaian dosen, dan nilai **sengaja tidak di-cache** untuk menghindari data usang.
8. **Standarisasi Bahasa Indonesia, WITA, Error Pages, UX Form, & Clean Look Mobile (`<= 768px`):**  
   *Keputusan & Alasan:* Aplikasi diseragamkan penuh menggunakan Bahasa Indonesia dengan zona waktu `Asia/Makassar` (**WITA**) dan `Carbon::setLocale('id')`, tombol merusak diberi warna kontras merah muda dan konfirmasi, formulir wajib diberi penanda `*`, aksi Admin pada pengumpulan disamakan menjadi `Lihat →`, notifikasi flash (termasuk umpan balik sukses login dan logout) memakai *floating toast* interaktif, serta dilengkapi 4 halaman error kustom (`403`, `404`, `419`, `500`) dan *empty state* di seluruh halaman daftar. Selain itu, ditambahkan proteksi anti-cache tombol Back (`PreventBackHistory`) dan token sekali pakai pencegah duplikasi form *create* (`PreventsDuplicateFormSubmission`), tombol ikon mata konsisten di seluruh input kata sandi (`<x-password-field>`), serta penghapusan bocoran kata sandi demo pada halaman login publik (`PR #89`; kata sandi akun demo produksi dicatat terpisah pada `docs/deployment.md`). Khusus tampilan layar kecil dan tabel padat (`<= 768px`), dilakukan penyempurnaan di `public/css/style.css` dan Blade: mengganti `overflow-x: hidden` menjadi `overflow-x: clip` agar sticky header tetap bekerja, meringkas breadcrumb panjang menjadi `... ›`, menyusun kartu metadata `2+1`, memberi pagination daftar peserta dan section list *collapsible*, menambahkan `$assignment->short_title` serta badge status tunggal di tabel pengumpulan mobile, serta menyederhanakan tabel rekap nilai kelas (`grades/course.blade.php`) menjadi baris ringkas yang dapat diklik untuk membuka rincian nilai tiap tugas.

---

## 5. Pengujian

### 5.1 Pengujian Otomatis (`PHPUnit Feature & Unit Tests`)
Suite pengujian otomatis dijalankan secara terisolasi menggunakan migrasi penuh terhadap **MySQL 8.0** (stack wajib proyek dan GitHub Actions CI):

```text
Tests:    113 passed (538 assertions)
Duration: 34.73s
```

> **Catatan Teknis Database Uji:** Pada uji coba lokal menggunakan driver SQLite `:memory:` sebelum penyelarasan akhir, test yang menguji nilai ENUM baru (`materials.type = 'text'` serta `assignments.status = 'closed'`) sempat terhenti pada `CHECK constraint failed` karena SQLite tidak mendukung `ALTER TABLE MODIFY COLUMN ENUM` (migrasi perluasan ENUM dijalankan khusus untuk driver `mysql`). Ketika seluruh suite terkini pasca `PR #89` dan perbaikan regresi dijalankan terhadap **MySQL 8.0** bersih, seluruh **113 test (538 assertions) lulus 100% tanpa kegagalan**.

| Berkas Pengujian | Jumlah Test | Cakupan & Skenario yang Diuji |
|---|:---:|---|
| `tests/Feature/AuthzTest.php` | **42** | Login/logout, otorisasi 3 peran pada dashboard, scoping `/courses`, CRUD MK/materi/tugas, proteksi draft, upload/view/grade submission, anti-IDOR, anti-eskalasi peran `/users`, registrasi admin, lupa sandi |
| `tests/Feature/PrioritySecurityAndFlowTest.php` | **13** | 10 test prioritas utama + 3 pelengkap 15 baris `docs/keamanan.md`: akses guest (`302`/`401`), IDOR download, mahasiswa luar/dosen lain (`403`), non-admin create/delete MK (`403`), non-dosen menilai (`403`), validasi file & skor invalid, scoping submission index, idempotensi enroll |
| `tests/Feature/NotificationQueueTest.php` | **13** | Dispatch event `AssignmentPublished` & `SubmissionGraded`, antrean `ShouldQueue`, pengabaian tugas revert ke draft, keamanan payload notifikasi (tanpa `score`), logging `failed()` dengan `submission_id`, endpoint unread count, anti-IDOR mark read, matriks nilai berbobot & skor `0.0` |
| `tests/Feature/ApiTest.php` | **11** | Login token Sanctum & validasi kredensial, penolakan `401` tanpa token, `/me`, `/courses` paginated `{data, meta}`, CRUD assignment, assignment `closed` terlihat mahasiswa vs `draft` tersembunyi, upsert nilai (`201` -> `200`), larangan admin menilai via API |
| `tests/Feature/RubricTieredGradingTest.php` | **11** | Otorisasi kelola rubrik, validasi total bobot wajib `100%`, kalkulasi skor otomatis & transaksi grade, anti-IDOR rincian rubrik, pembersihan `rubric_assessments` saat nilai dihapus, penguncian rubrik sudah dinilai (`isAssessed()`), formula `calculateScore()`, validasi kepemilikan ID kriteria/level asing |
| `tests/Feature/FileStorageTest.php` | **9** | Penyimpanan di disk privat `local` dengan nama teracak, penolakan ekstensi ilegal & > 5 MB, pembersihan berkas lama saat resubmission/hapus, perhitungan `is_late` server-side, penolakan lewat tenggat jika `allow_late=false`, anti-IDOR download materi & submission, tangkap error upload PHP |
| `tests/Feature/EnrollmentAndGradingTest.php` | **10** | Materi tipe `text`, enroll/unenroll peserta (termasuk multi-select `student_ids[]`), hapus nilai (`destroyGrade`) menolak akses tak berhak bahkan saat `grade === null`, paginasi & agregasi pengumpulan dosen, otorisasi & metrik rekap pengumpulan mata kuliah, header `no-store` & token sekali pakai anti-duplikasi form create (`PR #89`), serta regresi pembaruan tugas (`PUT /assignments/{assignment}`) |
| `tests/Feature/ProductionAndSeedingIntegrityTest.php` | **2** | Bebas pelanggaran `preventLazyLoading` pada detail pengguna terdaftar admin, serta idempotensi `DatabaseSeeder` memenuhi target minimal spesifikasi (≥100 submission, ≥5 MK, dll.) |
| `tests/Feature/ExampleTest.php` & `Unit/ExampleTest.php` | **2** | Smoke test root endpoint `/` dan boilerplate unit test |
| **Total** | **113** | **538 assertions — 100% PASS pada MySQL 8.0** |

### 5.2 Uji Otorisasi HTTP & CI Pipeline
- **Skrip `scripts/test-authz.sh` (Minggu 12):** Menguji 28 skenario HTTP *end-to-end* (dashboard multi-peran, MK, materi, tugas draft, IDOR submission, dan `/users`) dengan hasil **28 Passed, 0 Failed**.
- **GitHub Actions CI (`.github/workflows/ci.yml`):** Berjalan otomatis pada setiap `push` dan `pull_request` ke `main` memakai service `mysql:8.0` dan PHP `8.4`, mengeksekusi `composer install`, `php artisan migrate:fresh --seed --force`, `php artisan test`, serta `./scripts/test-authz.sh`.

### 5.3 Pengukuran Performa Sebelum vs Sesudah (`docs/performa.md`)
Pengukuran riil menggunakan **Laravel Debugbar** pada data seeder penuh (30 mahasiswa, 5 MK, 15 tugas, ratusan pengumpulan):

| Halaman yang Diuji | Query Sebelum | Query Sesudah | Waktu SQL Sebelum | Waktu SQL Sesudah | Perbaikan Utama |
|---|:---:|:---:|:---:|:---:|---|
| **Detail Mata Kuliah (`/courses/1`)** | 18 | **14** | 45.27 ms | **24.89 ms** (-45%) | `withCount('submissions')`, eager load `materials.course` & `assignments.course` |
| **Transkrip Mahasiswa (`/my-grades`)** | 12 | **9** | 43.71 ms | **19.44 ms** (-55%) | Eager load `lecturer`, **0 duplicate query** |
| **Daftar Tugas (`/courses/1/assignments`)** | 11 | **10** | 33.58 ms | **18.94 ms** (-44%) | Eliminasi query duplikat pemeriksaan Policy |
| **Dashboard Dosen (`/dashboard`)** | 10 | **6** | 19.50 ms | **10.20 ms** | Cache metrik 10 menit dengan auto-invalidation |
| **Rekap Nilai Kelas (`/courses/1/grades`)** | 10 | **10** | 19.77 ms | **19.77 ms** | Paginasi adaptif + pembatasan `whereIn('user_id', ...)` |

### 5.4 Uji Integrasi Alur Penuh di Server Produksi (`docs/integrasi.md`)
Pada **2 Desember 2026**, pengujian integrasi end-to-end dijalankan langsung terhadap server produksi (`https://kampuslms-kelompok-02.up.railway.app`) hingga seluruh skenario **berhasil 100% tanpa hambatan**:
1. **Keamanan, *Error State*, & Uji Terkontrol (`docs/integrasi.md`):** Login 3 peran sukses (`200`), akses `/.env` mengembalikan `404`, URL tidak dikenal menampilkan halaman `404` kustom, serta akses Mahasiswa ke `/users` maupun kelas/pengumpulan lain ditolak `403`; dilengkapi verifikasi alur terkontrol pada MK uji `INT534` (`Course ID: 8`, `Assignment ID: 201`, `Submission ID: 2191`, nilai `92.5`, lalu pembersihan kembali `DELETE /courses/8` → `200`).
2. **Uji Alur Akademik 7 Tahap Skala Kelas (`20 Mahasiswa` — Skenario Modul 15.1):** Seluruh rangkaian skenario diuji manual secara penuh dari nol:
   - **Tahap 1 (Admin):** Membuat mata kuliah baru, menugaskan dosen pengampu, memverifikasi *empty state* awal nol materi/tugas, dan mendaftarkan **20 mahasiswa** ke kelas.
   - **Tahap 2–3 (Dosen & Notifikasi):** Dosen mengunggah materi dan menerbitkan tugas tenggat besok; mahasiswa peserta kelas menerima notifikasi tugas baru.
   - **Tahap 4 (Pengumpulan 20 Mahasiswa):** **15 mahasiswa** mengumpulkan tepat waktu (berstatus **Tepat Waktu**), **3 mahasiswa** mengumpulkan melewati batas waktu (berstatus **Terlambat**), dan **2 mahasiswa** tidak mengumpulkan (`Belum`).
   - **Tahap 5 (Penilaian Dosen):** Dosen memeriksa daftar pengumpulan (`20 Mahasiswa`, `18 Kumpul`) dan menyelesaikan penilaian untuk ke-**18 pengumpulan** yang masuk (`0 Belum Dinilai`).
   - **Tahap 6 (Notifikasi & Rekap Mahasiswa):** Mahasiswa yang dinilai menerima notifikasi **Nilai Keluar** dan memverifikasi kesesuaian nilainya pada halaman **Nilai Saya** (`/my-grades`).
   - **Tahap 7 (Statistik Mata Kuliah Admin):** Admin memverifikasi data akhir melalui `/dashboard`, detail kelas (`/courses/{id}` menampilkan `20 Orang` terdaftar dan `18 Kumpul`), halaman pengumpulan kelas (`/courses/{id}/submissions` menampilkan ringkasan pengumpulan serta status penilaian *Sudah Dinilai* / *Belum Dinilai*, tanda *Tepat Waktu* / *Terlambat* pada baris pengumpulan, dan aksi `Lihat →`), serta matriks rekap nilai kelas (`/courses/{id}/grades` untuk 20 peserta).

---

## 6. Keamanan

Penerapan keamanan KampusLMS dibangun dengan model **Defense in Depth** (4 lapisan: Middleware/Session, Controller `Gate::authorize()`, Query-Level Data Scoping, dan Conditional UI `@can`) serta diverifikasi langsung pada `docs/keamanan.md`:

| No | Titik Rawan / Skenario Ancaman | Mekanisme Penutup Konkret | Verifikasi |
|:--:|---|---|---|
| 1 | **IDOR Detail & Unduhan Submission** (`/submissions/{id}`, `/download`) | `SubmissionPolicy@view` & `@download` memeriksa kepemilikan `$user->id === $submission->user_id`, dosen pengampu kelas, atau admin | `AuthzTest`, `FileStorageTest`, `PrioritySecurityAndFlowTest` (`403`) |
| 2 | **Kebocoran File Privat di Public Storage** | File disimpan di `storage/app/private` (`local` disk) dengan nama acak dan hanya dialirkan via `Storage::disk('local')->download()` setelah Policy lolos | `FileStorageTest`, uji `curl` tanpa login (`302`) |
| 3 | **IDOR Mata Kuliah & Materi Lintas Kelas** (`/courses/{id}`, `/materials/{id}/download`) | `CoursePolicy@view` dan `MaterialPolicy@download` memvalidasi keterikatan `course_user` bagi mahasiswa dan `lecturer_id` bagi dosen | `AuthzTest`, `PrioritySecurityAndFlowTest` (`403`) |
| 4 | **Modifikasi Sumber Daya MK Dosen Lain** (`courses/edit`, `materials`, `assignments`, `enroll`, `grades`) | Policy masing-masing memverifikasi `$user->id === $course->lecturer_id` di level controller & Form Request (`UpdateCourseRequest@authorize`) | `AuthzTest`, `PrioritySecurityAndFlowTest` (`403`) |
| 5 | **Privilege Escalation (`role=admin` saat edit user)** | Kolom `role` dikeluarkan dari `$fillable` pada `User.php`, dan `UserController@update` memeriksa `Gate::allows('updateRole', $user)` | `AuthzTest`, `PrioritySecurityAndFlowTest` (`role` tetap) |
| 6 | **Admin / Mahasiswa Memberi Nilai (Web & API)** | `GradePolicy@create/@update` dan `Api\SubmissionController@grade` secara ketat hanya mengizinkan `dosen` pengampu kelas terkait | `AuthzTest`, `ApiTest` (`403`) |
| 7 | **Manipulasi ID Kriteria/Level Rubrik Lintas Tugas** | `RubricController@store` memvalidasi apakah `id` kriteria/level berada dalam `$existingCriteriaIds` / `$existingLevelIds` rubrik target | `RubricTieredGradingTest` (Minggu 15 FIX) |
| 8 | **List Data Leak (`/courses` & `/assignments/{id}/submissions`)** | Query `index()` disaring langsung di controller sesuai peran; mahasiswa pada daftar submission dibatasi `.where('user_id', $user->id)` | `AuthzTest`, `PrioritySecurityAndFlowTest` |
| 9 | **Brute Force, Session Fixation, & User Enumeration** | `RateLimiter` (`5/menit`) pada web login & `throttle:5,1` di API, `session()->regenerate()` saat login, serta pesan error gagal login/lupa sandi seragam | `AuthController`, `PasswordResetController`, `ApiTest` |
| 10 | **Kebocoran Konfigurasi & Stack Trace Produksi** | `DocumentRoot` ke `/public`, `APP_DEBUG=false`, `URL::forceScheme('https')`, halaman error kustom `403`/`404`/`419`/`500`; uji `curl -I` ke `/.env`, `/storage/logs/laravel.log`, dan `/composer.json` seluruhnya mengembalikan `404 Not Found` | `docs/deployment.md`, `docs/integrasi.md` |

---

## 7. Deployment

### 7.1 Arsitektur Server Produksi
Aplikasi di-deploy pada **Railway Cloud Platform (PaaS)** dengan pipeline *auto-deploy* dari branch `main` GitHub:
- **Container Image (`Dockerfile`):** Berbasis `php:8.4-apache` (Debian Bookworm) dengan ekstensi `pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`, `zip`, dan `intl` (`libicu-dev`), menggunakan `mpm_prefork` dan `DocumentRoot /var/www/html/public`.
- **Managed Database & HTTPS Proxy:** Terhubung ke **MySQL 8.0 Managed Cloud Instance** di jaringan internal Railway dan berada di belakang reverse proxy edge HTTPS Railway.
- **Startup Otomatis (`docker/entrypoint.sh`):** Menyesuaikan port dinamis `$PORT`, membersihkan cache build lama, memastikan `storage:link`, menjalankan `php artisan migrate --force`, serta menjalankan `php artisan db:seed --force` **hanya jika** `User::count() === 0 && Course::count() === 0` agar redeploy tidak menggandakan data. Selain itu tersedia skrip `deploy.sh` yang menerapkan mode maintenance (`down --secret`), `queue:restart`, caching, dan verifikasi HTTP 200 sebelum `php artisan up`.

### 7.2 Kendala Deployment yang Pernah Ditemui & Penanganannya
1. **Mixed Content HTTP/HTTPS di Reverse Proxy Railway:** Railway mengakhiri SSL di *edge proxy* dan meneruskan request ke Apache container via HTTP internal, sehingga helper `asset()` sempat menghasilkan tautan `http://` yang diblokir browser. **Solusi:** Menambahkan `$middleware->trustProxies(at: '*')` di `bootstrap/app.php` dan `URL::forceScheme('https')` pada lingkungan produksi di `AppServiceProvider.php`.
2. **Seeder Crash di Produksi (`composer install --no-dev`):** `php artisan db:seed --force` sempat gagal dengan error `Class "Faker\Factory" not found` karena `fakerphp/faker` berada pada `require-dev`. **Solusi:** Memindahkan `fakerphp/faker` ke `require` utama di `composer.json`.
3. **Ketiadaan Ekstensi PHP `intl` pada Format Ukuran Berkas:** Halaman detail kelas dan pengumpulan sempat memicu HTTP 500 karena `Number::fileSize()` memerlukan ekstensi `intl`. **Solusi:** Menambahkan *fallback* perhitungan ukuran berkas berbasis PHP murni di model `Material` & `Submission`, serta memasang `libicu-dev` dan mengaktifkan ekstensi `intl` pada `Dockerfile`.
4. **Duplikasi Data Seeder saat Deploy/Seed Ulang:** Pada beberapa kali penyegaran aplikasi tanpa `migrate:fresh`, `DatabaseSeeder.php` sempat menggandakan data materi/tugas karena memanggil `::create()` tanpa pengecekan eksistensi. **Solusi:** Menambahkan guard idempoten pada `DatabaseSeeder::run()` (`if (Course::exists() || Material::exists() || ...) return;`), `DemoAccountSeeder` menggunakan `updateOrCreate()`, dan `docker/entrypoint.sh` hanya melakukan seeding saat database kosong — diperkuat dengan test `ProductionAndSeedingIntegrityTest::test_database_seeder_is_idempotent_and_meets_spec_minimums`.

---

## 8. Refleksi *(Evaluasi Jujur Proses & Pelajaran Tim)*

### 8.1 Hal yang Berhasil
1. **Disiplin Kolaborasi Branch & CI Hijau:** Seluruh anggota bekerja pada branch masing-masing dan hanya melakukan merge ke `main` lewat Pull Request dengan CI MySQL 8.0 yang menjalankan migrasi, seeding, feature test, dan skrip otorisasi. Ketika audit produksi akhir pasca `PR #89` menemukan celah regresi pada `AssignmentController::update()` yang belum tercakup test, tim langsung menutupnya disertai feature test baru agar tidak terulang.
2. **Arsitektur Policy & Fitur Diferensiasi yang Bersih:** Pemisahan otorisasi ke 7 berkas Policy dan query scoping menjaga seluruh endpoint aman dari IDOR. Penambahan Fitur Diferensiasi **Rubrik Penilaian Bertingkat** pada 4 tabel baru terbukti tidak mengganggu skema inti maupun test fitur wajib.
3. **Budaya Verifikasi Berbasis Bukti (Debugbar, Feature Test, & Uji Produksi):** Masalah N+1, error log, dan integrasi akhir tidak hanya ditebak, melainkan diukur langsung dengan Laravel Debugbar (`docs/performa.md`), direkam pada `docs/debugging.md`, dikunci dengan 113 test, serta diuji langsung dari nol di server produksi Railway (`docs/integrasi.md`).

### 8.2 Kegagalan, Kesalahan, & Kendala Nyata yang Dialami
Sebagai evaluasi jujur sepanjang 15 minggu pengerjaan proyek, berikut kesalahan dan kendala nyata yang sempat menghambat tim:
1. **Kegagalan Senyap Notifikasi & Bug Parameter `failed()`:** Pada implementasi awal penilaian, dosen melihat pesan *"Nilai berhasil disimpan."* di layar, namun lonceng mahasiswa tetap kosong tanpa error 500. Kami baru menemukan setelah melacak tabel `grades`, `jobs`, dan `SubmissionController::grade()` bahwa pemanggilan `event(new SubmissionGraded)` lupa dipasang. Saat audit lanjutan Minggu 14, ditemukan pula `SendGradeNotification::failed()` kekurangan parameter `SubmissionGraded $event`, sehingga `submission_id` di log error selalu `null`.
2. **Ketidakseragaman Rumus Nilai, Otorisasi Web vs API, dan Migrasi Enum Tertinggal (Baru Ketahuan di Audit Minggu 15):**
   - Pada awalnya `GradeController::courseGrades()` memakai rata-rata aritmetika skor mentah sementara `grades/student.blade.php` memakai persentase berbobot nilai maksimal `max_score`.
   - `Api\SubmissionController::grade()` sempat masih mengizinkan peran `admin` memberi nilai dan lupa mengirim event notifikasi, bertentangan dengan `GradePolicy` di sisi Web.
   - Formulir dan validasi sudah mendukung status tugas `'closed'` dan materi tipe `'text'`, namun definisi `ENUM` pada migrasi awal MySQL belum diperluas sehingga memicu SQL error `Data truncated` di MySQL 8.0 sampai akhirnya dibuatkan migrasi perluasan di akhir semester. Ini terjadi karena sebagian pengujian lokal sempat terlalu mengandalkan kondisi tertentu tanpa menyamakan jalur test Web, API, dan MySQL sekaligus.
3. **Iterasi UI, Mobile, & Perapian Lazy Loading di Akhir Semester:** Karena di awal-awal fokus kami tercurah pada backend dan desktop, pada Minggu 15 kami menemukan cukup banyak inkonsistensi tampilan: campuran Bahasa Inggris (`Dec`, `1 week ago`, `Hi,`, `Notifications`), perbedaan istilah *Pemberitahuan* vs *Notifikasi*, header mobile gagal *sticky* akibat `overflow-x: hidden` pada container pembungkusnya, kartu metadata 3 kolom bertabrakan di layar kecil, matriks nilai dan daftar pengumpulan terlalu lebar di ponsel (sehingga akhirnya diringkas menjadi tabel *expandable* pada `grades/course.blade.php` dan `short_title` pada `PR #85`), sempat terjadi `RouteNotFoundException` sesaat ketika memasang link kartu dashboard mahasiswa (`grades.my` seharusnya `grades.student`), serta masih ditemukannya celah lazy loading `submissions.assignment.course` di detail tugas sebelum diperbaiki pada `415bf97`.
4. **Duplikasi Data Seeder di Database Produksi:** Karena `DatabaseSeeder.php` awal hanya menggunakan `updateOrCreate()` untuk mata kuliah tetapi memakai `::create()` untuk materi dan tugas, database produksi Railway sempat menumpuk judul tugas ganda sebelum akhirnya ditutup dengan guard idempoten di `DatabaseSeeder.php` dan `docker/entrypoint.sh`.
5. **Ketidakkonsistenan Pesan Commit & Identitas Git Awal Semester:** Pada minggu 1–6, sebagian commit masih memakai pesan informal tanpa Conventional Commits dan beberapa anggota sempat memakai email/username Git lokal yang berbeda (sehingga tercatat sebagai dua nama pada `git shortlog`). Kebiasaan ini baru membaik sejak pertengahan semester dengan konvensi `feat:`/`fix:`/`docs:`/`test:` serta `git add -p`.

### 8.3 Hal yang Akan Dilakukan Berbeda pada Proyek Berikutnya
1. **Satukan Aturan Bisnis (*Single Source of Truth*) Sejak Awal:** Perhitungan nilai, validasi upload, dan aturan otorisasi lintas Web dan API sebaiknya dibungkus dalam Model/Action/Trait terpadu sejak awal agar Web dan API tidak pernah menyimpang.
2. **Test Otomatis Wajib Berjalan di Engine Database yang Sama dengan Produksi:** Setiap migrasi (terutama `ENUM` dan index) dan fitur baru wajib langsung diuji dengan PHPUnit terhadap MySQL 8.0, disertai *empty state* dan pengecekan kondisi batas seperti status `closed` dan `max_score != 100`.
3. **Audit Responsivitas Mobile dan Konsistensi Sejak Setiap PR:** Tidak menunggu Minggu 15 untuk menguji tampilan di lebar layar `375px`, menetapkan standar bahasa/timezone (`Asia/Makassar` + `Carbon::setLocale('id')`) sejak Minggu 1, serta menulis seluruh seeder secara idempoten dari awal.
4. **Kedisiplinan Git Sejak Hari Pertama:** Menyeragamkan satu konfigurasi `user.name` dan `user.email` per anggota, memakai *Conventional Commits* sejak commit ke-1, serta selalu meninjau perubahan lewat `git add -p` atau staging per bagian sebelum commit.

---

## 9. Pembagian Kerja

Pembagian tanggung jawab tim disesuaikan secara jujur dengan catatan kontribusi aktual di `README.md` dan keluaran riwayat repositori `git shortlog -sne HEAD` (per 10 Desember 2026, HEAD `3096324` pasca `PR #89` sebelum commit penutup regresi & dokumentasi):

| Nama Lengkap | NIM | Akun Git (`git shortlog`) | Total Commit | Bagian Utama yang Dikerjakan |
|---|---|---|:---:|---|
| **Chiko Dhiva Pramana** | `10241017` | `chikoci` | **98** | **Project Lead & Arsitektur Sistem:** Autentikasi Web, proteksi *brute force* & *session fixation*, lupa/reset kata sandi, layout utama & dashboard, REST API `/api/v1` Sanctum + API Resources, Dockerfile/entrypoint Railway + guard idempoten seeder, perbaikan N+1 detail pengguna, penyelarasan Web-API & rumus nilai, perbaikan regresi `AssignmentController::update()` + test penutup, serta pembersihan kode mati & Pint Minggu 15. |
| **Bella Alviana** | `10241015` | `BellaAlviana` *(73)* + `lalacantiks` *(1)* | **74** | **Mata Kuliah, Materi Privat & UI/UX:** CRUD & Policy mata kuliah (`CoursePolicy`) dan materi privat (`MaterialPolicy`), Form Request validasi (`StoreCourseRequest`, `UpdateCourseRequest`), komponen lonceng notifikasi & optimisasi query detail kelas, multi-select pendaftaran peserta (`PR #87`), rekap pengumpulan kelas, perbaikan lazy loading detail tugas (`415bf97`), *floating toast* terpusat termasuk saat login/logout (`PR #87`), judul ringkas (`short_title`), penyederhanaan rekap nilai *expandable*, review merge PR (`PR #89`), serta penyesuaian UI/UX Blade & Rubrik Bertingkat (`PR #85`). |
| **Armansyah** | `10241013` | `Armansyah` *(58)* + `kuahtelor` *(4)* | **62** | **Keamanan, Queue, Cache & Fitur Diferensiasi:** `UserPolicy` & anti *privilege escalation*, dokumen matriks IDOR (`docs/keamanan.md`), skrip `scripts/test-authz.sh`, GitHub Actions CI, event & listener antrean asinkron (`SubmissionGraded`), caching dashboard + invalidasi otomatis, catatan M14–M15 (`PR #88`), serta implementasi backend & feature test **Rubrik Penilaian Bertingkat**. |
| **Dawwas Eryansyah Pratama** | `10241019` | `Dawassss` *(40)* + `DawwasErry` *(22)* | **62** | **Tugas, Penilaian, Konsistensi UI & Mobile UX:** CRUD & Policy tugas (`AssignmentPolicy`), alur pengumpulan privat & penilaian (`SubmissionPolicy`, `GradePolicy`), Rekap Nilai Kelas & Transkrip Nilai Saya, indeks komposit performa, halaman error kustom `419`/`500`, konsistensi Bahasa Indonesia & WITA + `Carbon::setLocale('id')`, optimisasi responsivitas mobile (`overflow-x: clip`, breadcrumb elipsis, pagination peserta, collapsible list), proteksi anti-duplikasi submit (`PreventBackHistory`, `PreventsDuplicateFormSubmission`) & toggle ikon mata password (`PR #89`), review merge PR (`PR #85`, `#87`), uji alur penuh produksi 20 mahasiswa (`docs/integrasi.md`), serta penyusunan laporan akhir. |

> **Catatan Transparansi `git shortlog`:** Pada riwayat repositori terdapat alias nama/email lokal dari perangkat pengembangan yang sama (seperti `Dawassss` & `DawwasErry` untuk Dawwas Eryansyah Pratama; `Armansyah` & `kuahtelor` untuk Armansyah; serta `BellaAlviana` & `lalacantiks` untuk Bella Alviana). Hal ini dicatat terbuka di laporan agar hasil pencocokan `git shortlog` saat asesmen UAS tetap transparan dan dapat diverifikasi melalui alamat surel pada log commit.

---

## 10. Lampiran

### Lampiran A — Keluaran Lengkap Pengujian Otomatis Terbaru (`MySQL 8.0`)
Keluaran eksekusi `php artisan test` pada environment testing dengan database MySQL 8.0 bersih:
```text
   PASS  Tests\Unit\ExampleTest (1 test)
   PASS  Tests\Feature\ApiTest (11 tests)
   PASS  Tests\Feature\AuthzTest (42 tests)
   PASS  Tests\Feature\EnrollmentAndGradingTest (10 tests)
   PASS  Tests\Feature\ExampleTest (1 test)
   PASS  Tests\Feature\FileStorageTest (9 tests)
   PASS  Tests\Feature\NotificationQueueTest (13 tests)
   PASS  Tests\Feature\PrioritySecurityAndFlowTest (13 tests)
   PASS  Tests\Feature\ProductionAndSeedingIntegrityTest (2 tests)
   PASS  Tests\Feature\RubricTieredGradingTest (11 tests)

  Tests:    113 passed (538 assertions)
  Duration: 34.73s
```

### Lampiran B — Tangkapan Layar Implementasi Produksi, Keamanan, CI, & Dokumentasi Pendukung

Seluruh tangkapan layar aplikasi di bawah diambil langsung dari server produksi live ([https://kampuslms-kelompok-02.up.railway.app](https://kampuslms-kelompok-02.up.railway.app)) pasca finalisasi antarmuka `PR #85` beserta bukti pipeline CI GitHub Actions dan disimpan pada direktori `docs/img/`:

#### 1. Dashboard Multi-Peran (Administrator, Dosen Pengampu, & Mahasiswa)

**Dashboard Administrator (`/dashboard`):** Menampilkan ringkasan 3 kartu statistik sistem (`Pengguna`, `Mata Kuliah`, `Tugas`), tombol aksi cepat `+ Pengguna` / `+ Mata Kuliah`, serta daftar `Pengguna Terbaru` dan `Mata Kuliah Terbaru`.

![Dashboard Administrator KampusLMS](img/ui-dashboard-admin.png)

**Dashboard Dosen (`/dashboard`):** Menampilkan 3 kartu metrik pengajaran (`Mata Kuliah Diampu`, `Tugas Dikumpulkan`, `Menunggu Penilaian`), panel `Notifikasi`, daftar `Mata Kuliah Anda`, dan daftar `Pengumpulan Belum Dinilai` per kelas.

![Dashboard Dosen Pengampu KampusLMS](img/ui-dashboard-dosen.png)

**Dashboard Mahasiswa (`/dashboard`):** Menampilkan 3 kartu metrik interaktif (`Mata Kuliah Diikuti`, `Tugas Mendatang`, `Tugas Terkumpul`), panel `Notifikasi` berbahasa Indonesia dengan waktu relatif WITA, daftar `Mata Kuliah Anda`, dan jadwal `Tugas Mendatang`.

![Dashboard Mahasiswa KampusLMS](img/ui-dashboard-mahasiswa.jpg)

#### 2. Alur Akademik Skala Kelas (`20 Mahasiswa`), Pemantauan Admin, Penilaian, & Rekap Nilai

**Detail Mata Kuliah (`/courses/7` — `COBA` / `SI100`):** Memperlihatkan tampilan dosen pengampu, status `Aktif`, `Mahasiswa Terdaftar: 20 Orang`, materi perkuliahan privat, daftar tugas akademik, serta tombol `Pengumpulan` dan `Nilai`.

![Detail Mata Kuliah Uji Produksi 20 Mahasiswa](img/ui-courses-show.png)

**Daftar Pengumpulan & Penilaian — Sisi Dosen (`/assignments/18/submissions`):** Memperlihatkan ringkasan `20 Mahasiswa` dan `16 Kumpul`, penanda `WITA (Terlambat)` untuk pengumpulan melewati tenggat, nilai rubrik (`60.00`), serta tombol `Unduh` dan **`Beri Nilai →`**.

![Daftar Pengumpulan dan Penilaian Tugas Dosen](img/ui-submissions-daftar.jpg)

**Daftar Pengumpulan — Sisi Admin (`/assignments/18/submissions`):** Memperlihatkan pemisahan hak akses Bagian 3 Spesifikasi di produksi: Admin hanya dapat memantau nilai (`60.00`) dan membuka detail dengan tombol **`Lihat →`** tanpa tombol `Beri Nilai`.

![Daftar Pengumpulan Tugas Dilihat oleh Admin](img/ui-submissions-admin.jpg)

**Rekapitulasi Nilai Akademik Kelas (`/courses/7/grades?per_page=25`):** Memperlihatkan tampilan tabel *expandable* pasca `PR #85` (`TOTAL MAHASISWA: 20`, `TOTAL TUGAS: 1`, `25 / halaman`) dengan salah satu baris mahasiswa terbuka menampilkan `Rincian Nilai Tugas` (`60.0/100`).

![Rekapitulasi Nilai Akademik Kelas Expandable](img/ui-rekap-nilai-expandable.png)

**Pusat Notifikasi Mahasiswa (`/notifications`):** Memperlihatkan daftar notifikasi asinkron `Nilai Keluar` dan `Tugas Baru` dalam Bahasa Indonesia & zona waktu WITA, tanpa membocorkan angka nilai pada payload notifikasi.

![Pusat Notifikasi Mahasiswa](img/ui-pusat-notifikasi.png)

**Transkrip Nilai Saya Mahasiswa (`/my-grades`):** Memperlihatkan rekap nilai akhir berbobot (`92.5 A` pada mata kuliah Pemrograman Web), rincian nilai tiap tugas, dan catatan umpan balik dosen.

![Halaman Transkrip Nilai Saya Mahasiswa](img/ui-nilai-saya.png)

#### 3. Fitur Diferensiasi #9 — Rubrik Penilaian Bertingkat

**Pengelolaan Kriteria & Bobot Rubrik (`/assignments/{id}/rubric`):** Memperlihatkan validasi otomatis `Status Total Bobot Kriteria: 100% / 100%` (`Bobot Tepat 100% (Valid)`) untuk 2 kriteria berbobot `50%` lengkap dengan 4 tingkatan skor (`Sangat Baik 100%`, `Baik 80%`, `Cukup 60%`, `Kurang 40%`).

<p align="center">
  <img src="img/ui-rubrik-kelola.png" width="78%" alt="Halaman Kelola Kriteria dan Tingkatan Rubrik Bertingkat" />
</p>

**Evaluasi & Form Penilaian Berbasis Rubrik (`/submissions/{id}`):** Memperlihatkan rincian skor otomatis (`Nilai Diberikan: 60.00/100` dari 2 kriteria berbobot `50%` dengan capaian level `Cukup (60%)` bernilai `30.00` per kriteria) beserta kalkulasi estimasi otomatis saat dosen menilai.

<p align="center">
  <img src="img/ui-rubrik-penilaian.png" width="75%" alt="Evaluasi dan Form Penilaian Berbasis Rubrik Bertingkat" />
</p>

#### 4. Keamanan Produksi (`403 Forbidden`) & Pipeline CI GitHub Actions

**Proteksi Akses Lintas Peran di Produksi (`/users` diakses Mahasiswa):** Membuktikan kontrol otorisasi aktif di server produksi dengan menampilkan halaman error **`403 - Akses Ditolak`** berbahasa Indonesia tanpa kebocoran *stack trace*.

![Halaman Error 403 Akses Ditolak pada Server Produksi](img/sec-error-403.png)

**Keluaran GitHub Actions CI (`chikoci/kampuslms-kelompok-02`):** Menunjukkan job `laravel-tests` lulus penuh dalam `1m 1s` mencakup migrasi, seeder, PHPUnit (`Execute Tests`), serta skrip otorisasi (`Start Server & Test Authorization Script`).

![Status Hijau GitHub Actions CI](img/ci-github-actions.jpg)

#### 5. Uji Responsivitas Perangkat Mobile (`iOS Safari` pasca `PR #85` & Lintas Perangkat)

Tampilan halaman **Nilai Saya** dan **Detail Mata Kuliah** (`SI201 Pemrograman Web`) pada perangkat iPhone (`iOS Safari`) pasca `PR #85`, memperlihatkan breadcrumb elipsis, kartu metadata grid `2+1`, tombol drawer & badge notifikasi, serta seksi *collapsible* yang tetap rapi tanpa *overflow* horizontal:

<p align="center">
  <img src="img/mobile-nilai-saya.jpg" width="38%" alt="Halaman Nilai Saya pada iOS Safari Mobile" />
  &nbsp;&nbsp;&nbsp;
  <img src="img/mobile-courses-show.jpg" width="38%" alt="Halaman Detail Mata Kuliah pada iOS Safari Mobile" />
</p>

Selain tangkapan layar terbaru di atas, repositori juga menyimpan 4 tangkapan layar bukti uji smartphone awal lintas peran/OS (`Android Chrome` & `iOS Safari`) yang terdokumentasi di [`docs/deployment.md`](deployment.md):
- [`docs/img/mobile-mahasiswa-dashboard.jpg`](img/mobile-mahasiswa-dashboard.jpg) — Dashboard Mahasiswa (*Android Chrome*)
- [`docs/img/mobile-admin-dashboard.jpg`](img/mobile-admin-dashboard.jpg) — Dashboard Administrator (*Android Chrome*)
- [`docs/img/mobile-login-screen.jpg`](img/mobile-login-screen.jpg) — Halaman Login & Alert Keluar (*Android Chrome*)
- [`docs/img/mobile-dosen-ios-safari.jpg`](img/mobile-dosen-ios-safari.jpg) — Dashboard Dosen (*iOS Safari*)

#### 6. Diagram Perancangan ERD & Daftar Dokumen Teknis Pendukung (`docs/`)
- **Diagram ERD (`docs/img/`):**
  - [`docs/img/erd-inti-modul.png`](img/erd-inti-modul.png) — Diagram ERD Skema Inti Wajib (8 Tabel, Modul Bagian 4.1)
  - [`docs/img/erd-diferensiasi-rubrik.png`](img/erd-diferensiasi-rubrik.png) — Diagram ERD Fitur Diferensiasi #9 (Rubrik Penilaian Bertingkat, 4 Tabel Baru)
- **Dokumen Teknis Pendukung:**
  - [`docs/api.md`](api.md) — Spesifikasi & contoh request/response 15 endpoint REST API `/api/v1`
  - [`docs/keamanan.md`](keamanan.md) — Matriks 15 titik rawan IDOR dan mekanisme mitigasinya
  - [`docs/performa.md`](performa.md) — Pengukuran Laravel Debugbar sebelum vs sesudah optimisasi & kebijakan caching
  - [`docs/deployment.md`](deployment.md) — Arsitektur Docker/Railway, bukti `curl -I /.env` (`404 Not Found`), hasil `test-authz.sh` (28/28 PASS), & *post-mortem* produksi
  - [`docs/debugging.md`](debugging.md) — Kronologi 4 bug nyata beserta feature test pencegah regresinya
  - [`docs/integrasi.md`](integrasi.md) — Hasil uji integrasi 7 tahap alur penuh skala 20 mahasiswa di server produksi, audit *empty state* & halaman error kustom, serta daftar temuan Minggu 15 (`PR #81`–`#85`)
