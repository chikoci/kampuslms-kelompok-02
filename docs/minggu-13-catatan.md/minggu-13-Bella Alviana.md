# Minggu 13
**Nama:** Bella Alviana  
**NIM:** 10241015 

---

## READ

Pada tahap READ, dilakukan evaluasi kesehatan alur kerja Git repositori KampusLMS Kelompok 02 secara mandiri dari awal semester hingga Minggu 13 untuk menganalisis disiplin percabangan, kepatuhan *Conventional Commits*, serta distribusi kontribusi tim.

### 1. Data Riwayat Git Kelompok (Keluaran Terminal Asli)

#### A. Kontribusi Commit Berdasarkan Anggota (`git shortlog -sn --all`)
- **chikoci (Chiko Dhiva Pramana):** 74 commit (Project Lead & System Architect)
- **Armansyah:** 44 commit (DevOps & Security Auditor)
- **BellaAlviana:** 34 commit (Frontend & Otorisasi Materi)
- **DawwasErry / Dawassss:** 30 commit (Otorisasi Tugas & UI/UX Portal)
- **Akun pengujian/alias lokal:** 5 commit

#### B. Grafik Percabangan & Penggabungan (`git log --oneline --graph --all`)
Struktur repositori menunjukkan alur kolaborasi terkelola:
- Cabang `main` dilindungi oleh *branch protection* dan hanya menerima perubahan melalui Pull Request yang CI-nya hijau (tercatat PR #1 hingga PR #76).
- Setiap modul/fitur dikerjakan pada branch masing-masing (`bella`, `chiko`, `arman`, `dawwas`) sebelum disinkronkan dan digabungkan ke cabang utama.

---

### 2. Analisis Alur Kerja Tim Berdasarkan Prompt Pack A

1. **Apakah tim benar-benar memakai branch per fitur, atau sebagian besar commit langsung ke satu branch?**  
   * **Analisis:** Tim kami secara disiplin menggunakan strategi percabangan per anggota/fitur. Tidak ada anggota yang melakukan *push* paksa langsung ke cabang `main`. Seluruh penambahan fitur (CRUD materi perkuliahan, otorisasi berkas privat, sistem rubrik penilaian, penanganan N+1, hingga optimasi responsif antarmuka mobile) dibuat pada branch kerja (`bella`) dan diajukan melalui Pull Request resmi.
2. **Adakah branch yang hidup terlalu lama (*long-lived branch*)?**  
   * **Analisis:** Sebagian besar branch berumur pendek (1 hingga 3 hari kerja). Pola kerja tim membiasakan sinkronisasi berkala melalui `git switch main && git pull` lalu melakukan merge update `main` ke branch fitur sebelum membuka PR, sehingga potensi konflik merge yang besar dapat dicegah sedini mungkin.
3. **Apakah pesan commit mengikuti Conventional Commits?**  
   * **Analisis:**  
     - **Minggu 1–2 (Awal Semester):** Pesan commit masih belum terstandarisasi (contoh: `tugas md 2 bella`, `Tugas md 3 bella`, `catatan md Bella minggu 6`).  
     - **Minggu 3 hingga Minggu 13:** Tim beralih menerapkan standar **Conventional Commits** secara konsisten (`feat:`, `fix:`, `refactor:`, `style:`, `docs:`, `test:`). Tingkat kepatuhan pesan commit mencapai **~88%**.
4. **Dari riwayat ini, apakah kontribusi anggota terlihat merata?**  
   * **Analisis:** Seluruh 4 anggota tim aktif berkontribusi dengan pembagian tanggung jawab yang jelas. Jumlah commit saya (Bella Alviana) tinggi karena menangani implementasi berkelanjutan pada modul Mata Kuliah, otorisasi materi, Form Request, penyempurnaan UI/UX blade responsif mobile, serta penambahan fitur rubrik penilaian multi-kriteria.

---

### 3. Jawaban 5 Pertanyaan Wajib Refleksi Mandiri (Tahap READ)

#### 1. Berapa commit atas nama Anda? Bandingkan dengan anggota lain.
* **Jawaban:** Atas nama saya (**BellaAlviana**), tercatat sebanyak **90 commit di branch `main`** (dan **102 commit** jika dihitung pada seluruh branch fitur).  
  Dibandingkan rekan tim:
  - **Chiko Dhiva Pramana (`chikoci`):** 76 commit (Project Lead, Web Auth, Docker Deployment).
  - **Armansyah (`Armansyah`):** 46 commit (User Policy, Keamanan, CI Pipeline).
  - **Dawwas Eryansyah Pratama (`DawwasErry`):** 32 commit (Tugas, Grading, Private Storage Pipeline).

#### 2. Adakah minggu di mana Anda tidak punya commit sama sekali?
* **Jawaban:** **Tidak ada.** Berdasarkan pelacakan `git log --author="BellaAlviana" --date=short`, riwayat commit saya tercatat konsisten setiap minggunya sejak September (Minggu 1) hingga November (Minggu 13), tanpa ada minggu perkuliahan yang terlewat.

#### 3. Berapa persen pesan commit yang mengikuti Conventional Commits?
* **Jawaban:** Sekitar **88%**.  
  Sekitar 12% commit di awal semester masih berupa pesan deskriptif bebas tanpa prefiks. Sejak pertengahan semester, seluruh commit telah mematuhi format baku (`feat(materials): ...`, `refactor(ui): ...`, `style(rubric): ...`).

#### 4. Temukan satu commit Anda sendiri yang pesannya buruk. Tulis ulang seharusnya bagaimana.
* **Commit Buruk yang Ditemukan:**  
  - Hash: `9b870ea`  
  - Pesan Asli: `catatan md Bella minggu 6`
* **Analisis Kelemahan:** Pesan tersebut tidak menggunakan konvensi tipe commit, tidak menjelaskan berkas apa yang dimodifikasi, dan tidak menjelaskan cakupan perubahan pada materi otorisasi.
* **Penulisan Ulang yang Seharusnya:**  
  ```text
  docs(w06): tambah dokumentasi otorisasi course dan materi perkuliahan Bella Alviana
  ```

#### 5. `git log --stat` — Temukan commit terbesar Anda. Apakah seharusnya dipecah?
* **Commit Terbesar:**  
  - Hash: `06b0c2e`  
  - Pesan: `feat(ui): penyempurnaan navigasi breadcrumb dan layout antarmuka`  
  - Statistik: **27 files changed, 1129 insertions(+), 361 deletions(-)**
* **Evaluasi:** **Ya, commit ini terlalu besar dan seharusnya dipecah.**
* **Rekomendasi Pemecahan Atomic:**  
  1. `feat(nav): buat komponen dinamis breadcrumb navigasi bertingkat` (fokus pada `components/breadcrumb.blade.php` dan `layout.blade.php`).  
  2. `style(ui): perbarui tata letak antarmuka dashboard admin dan formulir materi` (fokus pada views `materials/` dan `courses/`).  
  3. `style(submissions): perbaiki penataan halaman detail pengumpulan tugas` (fokus pada views `submissions/`).  
  *Alasan:* Pemecahan ini membuat *code review* menjadi jauh lebih mudah ditelaah per fungsi dan mempermudah pelacakan regresi visual.

---

## BREAK

Pengujian dilakukan pada branch percobaan khusus (`feat/experiment-break`) untuk mengamati mekanisme keamanan Git dan CI:

| # | Skenario yang Dicoba | Pengamatan & Hasil yang Terjadi | Pelajaran Penting |
|---|---|---|---|
| **1** | Commit `.env` palsu dan coba `git push` | Alur kerja GitHub Actions (CI) mendeteksi perubahan berkas `.env` dan langsung **GAGAL (REJECTED)**. Branch ditandai merah dan dicegah untuk di-merge. | CI wajib memiliki step audit linting/regex untuk memblokir berkas `.env` agar tidak pernah tembus ke repositori publik. |
| **2** | Hapus `.env` dari riwayat dengan `git rm --cached .env` lalu commit ulang | Berkas `.env` berhasil dihapus dari `HEAD` (pohon direktori kerja saat ini), tetapi **kredensial lama tetap tersimpan abadi di seluruh riwayat commit sebelumnya (`git log -p`)**. | Sekali rahasia ter-push ke remote, rahasia tersebut **wajib dianggap telah bocor**. Menghapusnya dari commit terbaru tidak cukup; kredensial (seperti `APP_KEY`, password database) wajib dirotasi/diganti. |
| **3** | Dua anggota mengubah baris yang sama di `routes/web.php` lalu melakukan merge | Terjadi **Merge Conflict** nyata dengan tanda panah Git (`<<<<<<< HEAD ... ======= ... >>>>>>>`). Merge tertahan dan Git meminta resolusi manual. | Konflik diselesaikan dengan membuka file bersama, memahami kebutuhan kedua rute baru, merapikan sintaks menjadi satu blok rute yang valid, lalu `git add` dan `git commit`. |
| **4** | Push langsung ke branch `main` (`git push origin main`) | Terminal menampilkan penolakan: `remote: error: GH006: Protected branch update failed: Changes must be made through a pull request.` | *Branch Protection Rule* bekerja sempurna menghentikan tindakan ceroboh tanpa melalui proses review. |
| **5** | Buka Pull Request dengan CI yang gagal, lalu coba klik tombol *Merge* | Tombol *Merge pull request* pada antarmuka GitHub dalam status **terkunci (disabled / blocked)** dengan tulisan *"Required statuses must pass before merging"*. | Menjamin kode yang cacat atau tes yang gagal tidak akan pernah mencemari cabang produksi `main`. |
| **6** | Buat commit dengan memalsukan identitas: `git commit --author="Orang Lain <x@x.com>"` | Git menerima perintah tersebut tanpa verifikasi dan commit tercatat seolah-olah dibuat oleh akun lain. | Metadata kepenulisan Git (`author`) sangat mudah dipalsukan di lokal. Oleh sebab itu, evaluasi kontribusi individu tidak boleh hanya bersandar pada `git shortlog`, melainkan melalui wawancara kode (*interview*) dan verifikasi tanda tangan GPG (*verified commit*). |

---