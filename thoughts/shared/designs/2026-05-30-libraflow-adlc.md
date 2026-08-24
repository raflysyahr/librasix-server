---
date: 2026-05-30
topic: "ADLC - LibraFlow Application Development Life Cycle"
status: validated
---

# ADLC — LibraFlow: Sistem Perpustakaan Digital

## 1. Ringkasan Proyek

**LibraFlow** adalah aplikasi web manajemen perpustakaan digital berbasis **Laravel 13** yang mencakup manajemen buku, peminjaman, antrian booking, deposit buku langka, denda otomatis, wishlist, review, dan laporan PDF. Sistem mendukung **6 bahasa**, verifikasi email & SMS OTP, serta multi-level user (admin/user).

**Tujuan**: Digitalisasi penuh operasional perpustakaan — dari katalog, peminjaman, pengembalian, hingga pelaporan.

---

## 2. Fase 1 — Requirements Analysis

### 2.1 Stakeholders

| Stakeholder | Kepentingan |
|-------------|-------------|
| **Pustakawan (Admin)** | Mengelola buku, approve peminjaman, proses pengembalian, kelola denda, generate laporan |
| **Anggota (User)** | Mencari buku, pinjam, booking antrian, baca ebook, review, wishlist |
| **Pengembang** | Memelihara kode, nambah fitur, debugging |

### 2.2 Functional Requirements

#### FR1 — Manajemen Buku
- CRUD buku dengan metadata lengkap (ISBN, penulis, penerbit, kategori, stok, dll)
- Upload cover + ebook (PDF)
- Risk level: low / medium / high — menentukan aturan peminjaman
- Search & filter publik

#### FR2 — Manajemen Peminjaman
- User request → Admin approve → Loan aktif (7 hari default)
- Pengembalian dengan kalkulasi denda otomatis
- Perpanjangan max 3 hari, 1x per minggu
- Deposit untuk buku langka (risk_level = high)

#### FR3 — Booking Queue (Antrian FIFO)
- User masuk antrian saat stok habis
- Auto-promote saat stok tersedia
- Expired dalam 1 jam jika tidak diambil

#### FR4 — Ebook Reader
- Streaming PDF via signed URL (expire 2 jam)
- Bookmark progress baca per halaman

#### FR5 — Review & Rating
- Rating 1–5 per buku
- Filter kata kasar otomatis
- Admin bisa hapus review

#### FR6 — Wishlist
- Tambah/hapus buku favorit

#### FR7 — Notifikasi
- Notifikasi in-app (database-driven)
- Verifikasi email via email notification

#### FR8 — Laporan PDF
- 4 jenis: peminjaman, buku, denda, user
- Filter tanggal
- Export PDF via DomPDF

#### FR9 — Multi-Bahasa
- 6 bahasa: Indonesia, Inggris, Jepang, Korea, Melayu, Mandarin

#### FR10 — Verifikasi Pengguna
- Email verification (wajib)
- Phone verification via OTP (Twilio / simulation mode)

#### FR11 — Installation Wizard
- Multi-step web installer: DB config → migrate → admin creation → app settings

### 2.3 Non-Functional Requirements

| Kategori | Requirement |
|----------|-------------|
| **Keamanan** | Pessimistic locking pada transaksi kritis, rate limiting, signed URL, role-based access |
| **Kinerja** | Database queue untuk task async, cache database |
| **Reliabilitas** | Validasi input di semua level, error handling dengan try-catch |
| **Usability** | Multi-bahasa, responsive design (TailwindCSS), wizard instalasi |
| **Portability** | PHP 8.3+, MySQL, bisa jalan di shared hosting |

### 2.4 Constraints

- PHP ^8.3, Laravel ^13.0
- MySQL sebagai primary database
- Storage lokal (non-cloud)
- Twilio untuk SMS (opsional, bisa fallback simulation)

---

## 3. Fase 2 — System Design

### 3.1 Arsitektur Sistem

**Pattern**: MVC (Model-View-Controller) dengan Service Layer terbatas.

```
┌─────────────────────────────────────────────────────────────┐
│                        PRESENTATION                         │
│      Blade Views (resources/views/)                         │
│      TailwindCSS + Alpine.js + Chart.js                     │
├─────────────────────────────────────────────────────────────┤
│                        CONTROLLER                           │
│   BookController, LoanController, AdminController, ...      │
│     13 Controllers di app/Http/Controllers/                 │
├─────────────────────┬───────────────────────────────────────┤
│    MIDDLEWARE        │         SERVICE LAYER                │
│  • AdminMiddleware   │  • SmsService (Twilio)               │
│  • UserRoleMiddleware│  • BadWordService (filter)           │
│  • CheckInstalled    │                                       │
│  • Localization      │                                       │
├─────────────────────┴───────────────────────────────────────┤
│                        MODEL                                │
│  11 Eloquent Models + Relasi + Accessor + Mutator           │
├─────────────────────────────────────────────────────────────┤
│                    DATABASE / STORAGE                        │
│  MySQL (10 main tables) + SQLite (testing)                  │
│  Local storage: storage/app/ (ebooks, covers)               │
└─────────────────────────────────────────────────────────────┘
```

### 3.2 Arsitektur Database

**ERD Logical** (10 tabel utama):

```
users ──1:N── book_loans
users ──1:N── loan_requests
users ──1:N── bookings
users ──1:N── wishlists
users ──1:N── reviews
users ──1:N── notifications

books ──N:1── authors
books ──N:1── publishers
books ──N:1── categories
books ──1:N── book_loans
books ──1:N── loan_requests
books ──1:N── bookings
books ──1:N── wishlists
books ──1:N── reviews
```

### 3.3 Desain API / Routes

**Pola routing** terbagi dalam 4 grup:

| Grup | Prefiks | Middleware | Jumlah Route |
|------|---------|------------|-------------|
| Public | `/` | `web` | ~15 |
| Auth | `/email/*` | `auth` | ~4 |
| User | `/user/*` | `auth+verified+user.role` | ~25 |
| Admin | `/admin/*` | `auth+admin` | ~35 |
| Setup | `/setup/*` | `web` | ~6 |

### 3.4 Desain UI/UX

**Layout system**:
- **Guest layout**: Landing, login, register, katalog publik
- **User layout**: Dashboard, peminjaman, wishlist, profil
- **Admin layout**: Sidebar navigasi penuh, stats dashboard, CRUD tables

**Komponen Blade** reusable:
- `inputs.text`, `inputs.select`, `inputs.textarea`, `inputs.wrapper`, `inputs.label`

**Aliran utama user**:
```
Browse → Detail → Request Loan → (Admin Approve) → Active Loan → 
Read (Bookmark) → Return → (Denda jika overdue)
```

### 3.5 Security Design

| Aspek | Implementation |
|-------|---------------|
| **Authentication** | Laravel Auth scaffold + email verification |
| **Authorization** | 2 custom middleware: `admin`, `user.role` |
| **Rate Limiting** | throttle pada route sensitif (login, resend email, dll) |
| **Data Race** | `lockForUpdate()` pada semua operasi stok/peminjaman |
| **File Access** | Ebook disimpan di storage private, di-stream via signed URL |
| **Input** | Validasi FormRequest, bad word filter |
| **CSRF** | Laravel CSRF protection default |

---

## 4. Fase 3 — Implementation

### 4.1 Stack Implementasi

| Layer | Teknologi | Versi |
|-------|-----------|-------|
| Backend | Laravel | ^13.0 |
| Language | PHP | ^8.3 |
| Database | MySQL | - |
| Frontend | Blade + TailwindCSS + Alpine.js | v4 / ^3.14 |
| Build | Vite | 7.3 |
| Testing | PHPUnit | ^12.5 |
| PDF | DomPDF | ^3.1 |
| SMS | Twilio SDK | ^8.11 |

### 4.2 Struktur Project

```
app/
├── Console/Commands/        # Artisan commands (bookings:expire)
├── Exceptions/              # Custom exceptions
├── Helpers/                 # AssetHelper
├── Http/
│   ├── Controllers/         # 13 controllers (Auth/, Admin*, Book*, dll)
│   └── Middleware/          # 4 custom middleware
├── Models/                  # 11 Eloquent models
├── Notifications/           # VerifyEmailNotification
├── Providers/               # App, Telescope
├── Services/                # SmsService, BadWordService
└── View/Components/         # 6 Blade components

database/
├── migrations/              # 26 migration files
├── factories/               # 11 factories
└── seeders/                 # 6 seeders

resources/views/             # 70+ Blade views
routes/                      # web.php, setup.php, console.php

tests/
├── Feature/                 # 7 feature test files
└── Unit/                    # ModelTest
```

### 4.3 Fitur Utama yang Diimplementasikan

| Fitur | Kompleksitas | File Kunci |
|-------|-------------|------------|
| **Booking Queue FIFO** | Tinggi | LoanController, Booking model |
| **Deposit Buku Langka** | Tinggi | LoanController, BookLoan model |
| **Pessimistic Locking** | Medium | LoanController (approve, return, cancel) |
| **Multi-bahasa** | Medium | Localization middleware, 6 JSON files |
| **Ebook Streaming** | Medium | BookController, signed routes |
| **Install Wizard** | Medium | SetupController, CheckInstalled middleware |
| **Phone OTP** | Medium | SmsService, PhoneVerificationController |
| **Bad Word Filter** | Rendah | BadWordService, config/badwords.php |

### 4.4 Concurrency Handling

Semua operasi yang menyentuh **stok** atau **status peminjaman** menggunakan pessimistic locking (`lockForUpdate()`):

```
🔒 Approve Loan        → lock buku + loan_request
🔒 Return Loan         → lock buku + booking queue
🔒 Cancel Booking      → lock buku + next queue
🔒 Pay Deposit         → lock loan record
🔒 Submit Review       → lock review record
```

---

## 5. Fase 4 — Testing

### 5.1 Strategi Testing

| Layer | Tools | Coverage |
|-------|-------|----------|
| **Unit Test** | PHPUnit + Mockery | Model logic, accessor, validasi |
| **Feature Test** | PHPUnit + RefreshDatabase | Flow end-to-end per fitur |
| **Database** | SQLite in-memory | RefreshDatabase per test case |

### 5.2 Test Coverage

| Test File | Type | Fokus |
|-----------|------|-------|
| `tests/Unit/ModelTest.php` | Unit | Book risk label, Loan days overdue, canExtend, deposit, User isAdmin, phoneVerify, Booking isExpired/canUserBorrow (25+ tests) |
| `tests/Feature/BookTest.php` | Feature | CRUD buku, search, filter, admin access (20 tests) |
| `tests/Feature/AuthTest.php` | Feature | Login, register, logout flow |
| `tests/Feature/LoanTest.php` | Feature | Peminjaman, extend, wishlist, bookmark |
| `tests/Feature/ReviewTest.php` | Feature | Review CRUD + bad word filter |
| `tests/Feature/AdminTest.php` | Feature | Dashboard, user management |
| `tests/Feature/HomeTest.php` | Feature | Profile, notifications |
| `tests/Feature/CategoryTest.php` | Feature | Category CRUD |

### 5.3 Testing Config

```xml
<phpunit>
  <env name="DB_CONNECTION" value="sqlite"/>
  <env name="DB_DATABASE" value=":memory:"/>
  <env name="CACHE_STORE" value="array"/>
  <env name="QUEUE_CONNECTION" value="sync"/>
</phpunit>
```

### 5.4 Gap Analysis Testing

| Area | Status | Catatan |
|------|--------|---------|
| Model unit | ✅ Baik | 25+ test cases |
| Book CRUD | ✅ Baik | 20 tests |
| Auth flow | ✅ Dasar | Login/logout |
| Loan flow | ✅ Dasar | Flow utama tercover |
| Booking queue | ⚠️ Parsial | Perlu test untuk FIFO + auto-promote |
| Deposit | ❌ Belum | Tidak ada test khusus deposit |
| Ebook streaming | ❌ Belum | Signed URL + streaming |
| Multi-bahasa | ❌ Belum | Localization switching |
| Reports PDF | ❌ Belum | PDF generation |
| Console command | ❌ Belum | bookings:expire |

---

## 6. Fase 5 — Deployment

### 6.1 Environment Requirements

| Komponen | Spesifikasi |
|----------|-------------|
| **Web Server** | Apache / Nginx + PHP 8.3 FPM |
| **PHP** | ^8.3 dengan ekstensi: BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML, MySQL, GD |
| **Database** | MySQL 8.0+ |
| **Node.js** | 20+ (untuk build asset) |
| **Storage** | 1GB+ untuk ebook & cover |

### 6.2 Deployment Steps

```bash
# 1. Clone & install
git clone <repo>
composer install --no-dev --optimize-autoloader

# 2. Environment
cp .env.example .env
php artisan key:generate
# Edit .env: DB, APP_URL, APP_ENV=production, APP_DEBUG=false

# 3. Database
php artisan migrate --force

# 4. Frontend
npm install && npm run build

# 5. Optimization
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Queue Worker (background)
php artisan queue:work --daemon &

# 7. Cron (booking:expire setiap menit)
* * * * * php /path/to/artisan bookings:expire >> /dev/null 2>&1
```

### 6.3 Cron Jobs

| Task | Schedule | Command |
|------|----------|---------|
| Expire booking | Setiap menit | `bookings:expire` |

### 6.4 Queue Worker

Queue diperlukan untuk task async (notifikasi, sms, dll). Konfigurasi:
- Driver: `database`
- Worker: `php artisan queue:work --sleep=3 --tries=3`

---

## 7. Fase 6 — Maintenance

### 7.1 Routine Tasks

| Interval | Task | Command |
|----------|------|---------|
| Setiap menit | Expire booking overdue | `bookings:expire` |
| Harian | Backup database | `mysqldump` |
| Bulanan | Arsip laporan PDF | Manual / script |
| Per-release | Update dependencies | `composer update` |

### 7.2 Monitoring

- **Laravel Telescope** menyediakan debugging real-time (request, exceptions, queries, mail, cache, dll)
- **Queue monitoring**: `jobs` table menampilkan antrian pending/failed
- **Log**: `storage/logs/laravel.log` untuk error tracking

### 7.3 Known Technical Debt

| Item | Priority | Notes |
|------|----------|-------|
| Notification model custom (bukan Laravel native) | Medium | Migrasi ke `database` notification channel Laravel |
| Beberapa controller terlalu gemuk (LoanController) | Medium | Ekstraksi ke Service classes |
| Test coverage untuk booking queue + deposit | High | Perlu ditambah |
| Tidak ada API resource / form request khusus | Rendah | Validasi inline di controller |
| `lockForUpdate()` tanpa transaction wrapper di beberapa tempat | Medium | Perlu audit dan refactor |

### 7.4 Scalability Considerations

- **Database queue** bisa diganti Redis untuk throughput lebih tinggi
- **Storage** bisa dipindahkan ke S3-compatible object storage
- **Read replicas** untuk beban katalog yang tinggi
- **Caching** bisa ditambah Redis untuk halaman katalog publik

---

## 8. Matriks Traceability Requirements

| FR ID | Deskripsi | Controller | Model | Test |
|-------|-----------|-----------|-------|------|
| FR1 | Manajemen Buku | BookController | Book | BookTest |
| FR2 | Peminjaman | LoanController | BookLoan | LoanTest |
| FR3 | Booking Queue | LoanController | Booking | ⚠️ Parsial |
| FR4 | Ebook Reader | BookController | Book | ❌ |
| FR5 | Review & Rating | ReviewController | Review | ReviewTest |
| FR6 | Wishlist | LoanController | Wishlist | LoanTest (parsial) |
| FR7 | Notifikasi | HomeController | Notification | HomeTest (parsial) |
| FR8 | Laporan PDF | ReportController | - | ❌ |
| FR9 | Multi-Bahasa | Localization MW | - | ❌ |
| FR10 | Verifikasi | Auth + PhoneVerification | User | AuthTest |
| FR11 | Install Wizard | SetupController | - | ❌ |

---

## 9. Glossary

| Istilah | Definisi |
|---------|----------|
| **Loan** | Peminjaman aktif buku oleh user |
| **Booking** | Antrian menunggu buku tersedia |
| **Deposit** | Uang jaminan untuk buku langka |
| **Risk Level** | Tingkat risiko buku (low/medium/high) |
| **Signed URL** | URL sementara (2 jam) untuk akses ebook |
| **DomPDF** | Library PHP untuk generate PDF |
| **Twilio** | Layanan SMS/WhatsApp API |

---

## 10. Open Questions

- Apakah perlu migrasi notification ke Laravel native database channel?
- Apakah perlu API REST untuk integrasi mobile app di masa depan?
- Apakah backup database sudah terotomatisasi?
- Apakah perlu monitoring uptime (Pingdom, UptimeRobot)?

---

*Dokumen ADLC ini dibuat berdasarkan analisis kode sumber proyek LibraFlow per 30 Mei 2026.*
