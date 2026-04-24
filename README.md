# 📝 EduExam — Sistem Ujian Online

Sistem ujian online berbasis web yang dibangun dengan **Laravel 12**, dirancang untuk penyelenggaraan ujian digital yang aman, terstruktur, dan mudah dikelola oleh institusi pendidikan.

---

## 📋 Daftar Isi

1. [Fitur Utama](#-fitur-utama)
2. [Teknologi yang Digunakan](#-teknologi-yang-digunakan)
3. [Persyaratan Sistem](#-persyaratan-sistem)
4. [Instalasi & Setup](#-instalasi--setup)
5. [Konfigurasi Environment](#%EF%B8%8F-konfigurasi-environment)
6. [Struktur Database](#-struktur-database)
7. [Struktur Folder Aplikasi](#-struktur-folder-aplikasi)
8. [Alur Penggunaan](#-alur-penggunaan)
9. [Peran & Hak Akses](#-peran--hak-akses)
10. [Fitur Anti-Kecurangan](#-fitur-anti-kecurangan)
11. [Sistem Passcode](#-sistem-passcode)
12. [Akun Default](#-akun-default)
13. [Menjalankan Aplikasi](#-menjalankan-aplikasi)
14. [Perintah Artisan Tambahan](#-perintah-artisan-tambahan)

---

## 🚀 Fitur Utama

### Peserta Ujian
- Masuk ujian menggunakan **passcode ujian + nama + email**
- Dukungan tipe soal: **Pilihan Ganda**, **Benar/Salah**, dan **Uraian (Essay)**
- Navigasi soal bebas (nomor soal) tanpa kehilangan jawaban yang sudah disimpan
- Timer ujian real-time dengan peringatan warna (5 menit = oranye, merah)
- Auto-submit saat waktu habis
- Halaman hasil ujian setelah selesai mengerjakan
- Jika peserta disconnect dan kembali, otomatis lanjut dari soal terakhir yang dikerjakan

### Admin (Pengawas Ujian)
- Buat dan kelola ujian (draft → aktif → ditutup)
- Manajemen soal: tambah manual, atau **import massal via Excel**
- Export template soal Excel untuk kemudahan pengisian
- **1 passcode per ujian** — dibagikan ke semua peserta
- Regenerate passcode kapan saja tanpa mengganggu peserta yang sedang mengerjakan
- **Monitoring real-time** peserta yang sedang mengerjakan ujian
- Blokir / **buka blokir peserta** — peserta langsung otomatis lanjut tanpa refresh manual
- Penilaian manual soal essay
- Melihat detail jawaban dan skor setiap peserta

### Super Admin
- Manajemen akun admin (buat, edit, nonaktifkan)
- Pantau semua ujian dari semua admin
- Konfigurasi global sistem (durasi default, skor pelanggaran, passing grade)
- **Audit Log** lengkap: setiap perubahan data tercatat otomatis
- Statistik sistem secara keseluruhan

---

## 🛠 Teknologi yang Digunakan

| Teknologi | Versi | Kegunaan |
|---|---|---|
| **Laravel** | 12.x | PHP Framework backend |
| **PHP** | ≥ 8.2 | Bahasa pemrograman |
| **MySQL** | ≥ 8.0 | Database utama |
| **Tailwind CSS** | v4 | Styling & design system |
| **Alpine.js** | v3.14 | Interaktivitas UI ringan |
| **Chart.js** | latest | Visualisasi statistik (dashboard) |
| **Vite** | v7 | Asset bundler (CSS/JS) |
| **Maatwebsite Excel** | 3.x | Import/export soal via Excel |
| **PhpSpreadsheet** | latest | Generate template Excel |

---

## ⚙️ Persyaratan Sistem

- **PHP** >= 8.2 dengan ekstensi: `OpenSSL`, `PDO`, `Mbstring`, `Tokenizer`, `XML`, `Ctype`, `JSON`, `GD`
- **Composer** >= 2.0
- **Node.js** >= 18.x dan **npm** >= 9.x
- **MySQL** >= 8.0 atau **MariaDB** >= 10.6
- **Git**

---

## 📦 Instalasi & Setup

### 1. Clone Repository

```bash
git clone https://github.com/username/ujian-online.git
cd ujian-online
```

### 2. Install Dependensi PHP

```bash
composer install
```

### 3. Install Dependensi Node.js

```bash
npm install
```

### 4. Salin File Environment

```bash
cp .env.example .env
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Konfigurasi Database

Edit file `.env` sesuai konfigurasi database Anda (lihat bagian [Konfigurasi Environment](#konfigurasi-environment)).

### 7. Jalankan Migrasi & Seeder

```bash
php artisan migrate --seed
```

> ⚠️ Perintah ini akan membuat semua tabel dan mengisi data awal (akun Super Admin & Admin demo).

### 8. Build Asset Frontend

```bash
npm run build
```

---

## ⚙️ Konfigurasi Environment

Berikut konfigurasi penting di file `.env`:

```env
# Nama & URL Aplikasi
APP_NAME="EduExam"
APP_URL=http://127.0.0.1:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ujian_online
DB_USERNAME=root
DB_PASSWORD=

# Session (gunakan database agar lebih stabil)
SESSION_DRIVER=database
SESSION_LIFETIME=180

# Cache & Queue
CACHE_STORE=database
QUEUE_CONNECTION=database

# Broadcasting (opsional, untuk monitoring real-time)
BROADCAST_CONNECTION=reverb
```

> 💡 **Catatan:** Session driver `database` memerlukan tabel `sessions` yang sudah dibuat oleh migrasi bawaan Laravel.

---

## 🗄 Struktur Database

### Tabel Utama

| Tabel | Deskripsi |
|---|---|
| `users` | Akun Super Admin & Admin |
| `exams` | Data ujian (judul, durasi, status, dll.) |
| `passcodes` | Kode akses ujian (1 per ujian, shared) |
| `questions` | Soal ujian (pilihan ganda, B/S, essay) |
| `question_options` | Pilihan jawaban untuk soal objektif |
| `participants` | Data peserta yang mengikuti ujian |
| `participant_answers` | Jawaban setiap peserta per soal |
| `violation_logs` | Log pelanggaran anti-kecurangan |
| `audit_logs` | Log aktivitas super admin |
| `global_settings` | Konfigurasi global sistem |

### Relasi Antar Tabel

```
users (admin)
  └── exams (1:N)
        ├── passcodes (1:1 — satu passcode per ujian)
        ├── questions (1:N)
        │     └── question_options (1:N)
        └── participants (1:N)
              ├── participant_answers (1:N)
              └── violation_logs (1:N)

users (super_admin)
  └── audit_logs (1:N)
```

### Kolom Penting `participants`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `exam_id` | FK | Ujian yang diikuti |
| `name` | string | Nama peserta |
| `email` | string | Email peserta (unik per ujian) |
| `session_token` | string | Token sesi ujian (64 char SHA256) |
| `question_order` | JSON | Urutan soal yang ditampilkan (acak) |
| `last_question_index` | int | Posisi soal terakhir yang dilihat |
| `status` | enum | `waiting`, `ongoing`, `completed`, `blocked` |
| `is_blocked` | boolean | Flag blokir akibat pelanggaran |
| `violation_score` | int | Total skor pelanggaran |
| `score` | decimal | Nilai akhir ujian (0–100) |
| `is_passed` | boolean/null | Lulus/tidak lulus (`null` = essay belum dinilai) |

---

## 📁 Struktur Folder Aplikasi

```
app/
├── Console/Commands/
│   └── GenerateQuestionTemplate.php    # Command: php artisan template:questions
├── Events/
│   ├── ParticipantStatusUpdated.php
│   └── ViolationDetected.php
├── Exports/
│   └── QuestionTemplateExport.php      # Template Excel dua sheet
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── DashboardController.php
│   │   │   ├── ExamController.php
│   │   │   ├── MonitorController.php   # Monitoring real-time
│   │   │   ├── PasscodeController.php  # Manajemen passcode ujian
│   │   │   ├── QuestionController.php  # CRUD + import Excel
│   │   │   └── ResultController.php
│   │   ├── Auth/
│   │   │   └── LoginController.php
│   │   ├── Exam/
│   │   │   ├── AnswerController.php    # Simpan jawaban via AJAX
│   │   │   ├── ExamSessionController.php # Mulai, navigasi soal, heartbeat
│   │   │   ├── ParticipantController.php # Enter, verify, blocked, poll-status
│   │   │   ├── SubmitController.php    # Submit & halaman hasil
│   │   │   └── ViolationController.php # Laporan pelanggaran dari JS
│   │   └── SuperAdmin/
│   │       ├── AdminController.php
│   │       ├── AuditLogController.php
│   │       ├── DashboardController.php
│   │       ├── ExamOverviewController.php
│   │       └── SettingController.php
│   └── Middleware/
│       ├── EnsureAdmin.php
│       ├── EnsureParticipantSession.php
│       └── EnsureSuperAdmin.php
├── Imports/
│   └── QuestionsImport.php             # Import Excel soal
├── Jobs/
│   └── AutoSubmitExam.php              # Auto-submit saat waktu habis
└── Models/
    ├── AuditLog.php
    ├── Exam.php
    ├── GlobalSetting.php
    ├── Participant.php
    ├── ParticipantAnswer.php
    ├── Passcode.php
    ├── Question.php
    ├── QuestionOption.php
    ├── User.php
    └── ViolationLog.php

resources/
├── css/
│   └── app.css                         # Tailwind v4 + custom styles
├── js/
│   ├── app.js                          # Alpine.js & Chart.js entry
│   └── exam-monitor.js                 # Anti-cheat detector (juga di public/js/)
└── views/
    ├── layouts/
    │   ├── app.blade.php               # Layout admin/superadmin
    │   └── exam.blade.php              # Layout peserta ujian
    ├── auth/
    │   └── login.blade.php
    ├── exam/                           # Halaman peserta
    │   ├── enter.blade.php             # Form masuk ujian
    │   ├── start.blade.php             # Konfirmasi mulai ujian
    │   ├── question.blade.php          # Halaman soal ujian
    │   ├── result.blade.php            # Hasil ujian
    │   └── blocked.blade.php           # Halaman terblokir (auto-polling)
    ├── admin/                          # Halaman admin
    │   ├── dashboard.blade.php
    │   ├── exams/
    │   ├── questions/
    │   ├── passcodes/
    │   ├── monitor/
    │   └── results/
    └── superadmin/                     # Halaman super admin
        ├── dashboard.blade.php
        ├── admins/
        ├── exams/
        ├── audit-logs/
        └── settings/

public/
└── js/
    └── exam-monitor.js                 # Salinan statis (tidak melalui Vite)

routes/
├── web.php                             # Route peserta & auth
├── admin.php                           # Route admin (prefix: /admin)
└── superadmin.php                      # Route super admin (prefix: /superadmin)
```

---

## 🔄 Alur Penggunaan

### Alur Admin — Membuat & Mengelola Ujian

```
1. Login → /login
2. Dashboard Admin → /admin/dashboard
3. Buat Ujian Baru → /admin/exams/create
   ├── Isi: judul, deskripsi, durasi, KKM, max skor pelanggaran
   └── Konfigurasi: acak soal, acak pilihan, jumlah soal ditampilkan
4. Tambah Soal → /admin/exams/{id}/questions
   ├── Manual: isi form satu per satu
   └── Import Excel: unduh template → isi → upload
5. Lihat Kode Ujian → /admin/exams/{id}/passcodes
   ├── Passcode otomatis ter-generate (atau generate manual)
   └── Bagikan kode ke peserta (format: XXXX-XXXX)
6. Aktifkan Ujian → Ubah status dari "Draft" ke "Aktif"
7. Monitor Ujian → /admin/exams/{id}/monitor
   ├── Lihat peserta yang sedang mengerjakan
   ├── Blokir peserta yang mencurigakan
   └── Buka blokir peserta (peserta otomatis lanjut)
8. Lihat Hasil → /admin/exams/{id}/results
   └── Nilai soal essay secara manual
```

### Alur Peserta Ujian

```
1. Buka → /exam (halaman masuk)
2. Isi form: Nama + Email + Kode Ujian (XXXX-XXXX)
3. Halaman konfirmasi mulai ujian → /exam/start
4. Kerjakan soal → /exam/question/{index}
   ├── Navigasi bebas antar soal via nomor soal
   ├── Simpan jawaban otomatis per soal
   └── Timer countdown di pojok kiri atas
5. Selesai → Klik "Selesai" → Konfirmasi → Submit
6. Lihat hasil → /exam/result
   ├── Nilai akhir dan status lulus/tidak lulus
   └── Review jawaban (jika ujian sudah ditutup)
```

### Skenario Khusus

| Skenario | Perilaku Sistem |
|---|---|
| Peserta kembali setelah disconnect | Otomatis lanjut dari soal terakhir |
| Email yang sama masuk lagi | Lanjutkan sesi yang sudah ada |
| Waktu ujian habis | Auto-submit otomatis via heartbeat |
| Peserta diblokir | Redirect ke `/exam/blocked`, polling otomatis setiap 4 detik |
| Admin buka blokir | Peserta otomatis redirect lanjut ujian (tanpa refresh manual) |

---

## 👥 Peran & Hak Akses

### `super_admin`
- Mengelola akun admin
- Melihat seluruh ujian dari semua admin
- Mengakses audit log aktivitas sistem
- Mengatur konfigurasi global (durasi default, KKM, dll.)

### `admin`
- Membuat dan mengelola ujian sendiri
- Menambah dan mengimpor soal
- Melihat dan membagikan passcode ujian
- Memonitor peserta yang sedang ujian
- Memblokir atau membuka blokir peserta
- Menilai jawaban essay

### Peserta (tanpa akun)
- Masuk menggunakan passcode ujian + nama + email
- Mengerjakan ujian
- Melihat hasil setelah submit

---

## 🛡 Fitur Anti-Kecurangan

`exam-monitor.js` berjalan secara diam-diam di latar belakang saat peserta mengerjakan ujian.

### Pelanggaran yang Dideteksi

| Kode | Deskripsi | Skor |
|---|---|---|
| `tab_switch` | Pindah tab atau minimize browser | +1 |
| `window_blur` | Meninggalkan jendela > 30 detik | +2 |
| `copy_text` | Menyalin teks soal | +1 |
| `screenshot` | Menekan tombol PrintScreen | +1 |
| `shortcut_blocked` | F12, Ctrl+Shift+I/J/C, Ctrl+U | +2 |

### Cara Kerja

1. Setiap pelanggaran dikirim via AJAX ke `/exam/violation`
2. Skor pelanggaran diakumulasi di kolom `violation_score`
3. Jika `violation_score >= max_violation_score` → peserta **otomatis diblokir**
4. **Notifikasi toast** muncul di pojok kanan atas dengan progress bar skor
5. Jika diblokir → overlay hitam langsung tampil → redirect ke `/exam/blocked`
6. **Heartbeat** setiap 10 detik untuk sinkronisasi status

### Yang Sengaja Tidak Dideteksi
- Resize jendela browser — false positive tinggi (split screen, taskbar)
- DevTools via debugger — menyebabkan lag/freeze
- Ctrl+S — bukan indikasi kecurangan

---

## 🔑 Sistem Passcode

- **1 passcode per ujian** — semua peserta menggunakan kode yang sama
- Format: `XXXX-XXXX` (8 karakter alfanumerik kapital, contoh: `ABCD-1234`)
- Passcode otomatis ter-generate saat admin mengaktifkan ujian (jika belum ada)
- Admin bisa regenerate kapan saja; peserta yang sedang mengerjakan **tidak terganggu**
- Passcode bisa dinonaktifkan sementara untuk mencegah peserta baru masuk
- Bisa diatur masa berlaku (expires_at)

---

## 🔐 Akun Default

Setelah menjalankan `php artisan migrate --seed`:

| Peran | Email | Password |
|---|---|---|
| **Super Admin** | `superadmin@ujian.com` | `password` |
| **Admin** | `admin@ujian.com` | `password` |

> ⚠️ **Segera ganti password setelah login pertama!**

---

## ▶️ Menjalankan Aplikasi

Diperlukan **2 terminal** yang berjalan bersamaan:

**Terminal 1 — Backend (Laravel)**
```bash
php artisan serve
```

**Terminal 2 — Frontend (Vite dev server)**
```bash
npm run dev
```

Akses aplikasi di: **http://127.0.0.1:8000**

### URL Penting

| Halaman | URL |
|---|---|
| Masuk Peserta | `http://127.0.0.1:8000/exam` |
| Login Admin | `http://127.0.0.1:8000/login` |
| Dashboard Admin | `http://127.0.0.1:8000/admin/dashboard` |
| Dashboard Super Admin | `http://127.0.0.1:8000/superadmin/dashboard` |

---

## 🖥 Perintah Artisan Tambahan

```bash
# Reset database + seed ulang (HAPUS SEMUA DATA)
php artisan migrate:fresh --seed

# Generate template Excel soal ke public/templates/
php artisan template:questions

# Bersihkan cache view
php artisan view:clear

# Bersihkan cache aplikasi
php artisan cache:clear

# Cache routes untuk produksi
php artisan route:cache

# Lihat semua log real-time
php artisan pail
```

---

## 📊 Format Import Soal Excel

Unduh template di: **Admin → Soal → Download Template**

### Sheet "Data Soal"

| Kolom | Nilai Yang Diterima | Wajib |
|---|---|---|
| `type` | `multiple_choice` / `true_false` / `essay` | ✅ |
| `question_text` | Teks soal (bebas) | ✅ |
| `option_a` | Teks pilihan A | Untuk MC/TF |
| `option_b` | Teks pilihan B | Untuk MC/TF |
| `option_c` | Teks pilihan C | Untuk MC |
| `option_d` | Teks pilihan D | Untuk MC |
| `correct_option` | `a` / `b` / `c` / `d` | Untuk MC/TF |
| `points` | Angka 1–100 | ✅ |
| `essay_answer_key` | Kunci jawaban uraian | Untuk Essay |

---

## 🔧 Catatan Teknis

- **Session driver** harus `database` — jangan gunakan `file` agar sesi peserta tidak hilang saat server restart
- **`exam-monitor.js`** disimpan di dua lokasi: `resources/js/` (source) dan `public/js/` (runtime). Setelah mengedit source, jalankan `npm run build` lalu salin ulang ke `public/js/`
- **CSRF Token** dikecualikan untuk endpoint `/exam/violation`, `/exam/answer`, dan `/exam/heartbeat` karena dikirim via fetch dengan header `X-CSRF-TOKEN`
- **Soft Delete** digunakan pada tabel `exams` — ujian yang dihapus tidak langsung hilang dari database

---

## 📄 Lisensi

Proyek ini dibuat untuk keperluan internal / akademik. Hak cipta © 2026.
