# LibraSix - Dokumentasi Ringkas

---

## 📝 Catatan

- **Nama**: LibraSix - Sistem Perpustakaan Digital
- **Framework**: Laravel 13 + PHP 8.3
- **Arsitektur**: Modular monolith (`app/Modules/{Catalog,Loan,Payment,Review,User}`)
- **Database**: MySQL (perpustakaanv2)
- **UI**: Blade + TailwindCSS + Alpine.js
- **Bahasa**: Indonesian (views, messages) + i18n (en, id, ja, ko, ms, zh)
- **Payment Gateway**: Midtrans (QRIS, Bank Transfer)
- **Mobile Auth**: OAuth2 Authorization Code + PKCE (login via web, lihat `docs/mobile_api.md`)

### Ketentuan Fitur

1. **User Roles**: `admin` | `user`
2. **Book Risk**: `low` (Umum max 5 buku), `medium` (Terbatas max 2), `high` (Langka max 1 + deposit)
3. **Loan Duration**: Default 7 hari, extend max 3 hari (1x, cooldown 7 hari setelah extend+return)
4. **Denda**: `hari × late_fee_per_hari × risk_multiplier` (multiplier: low=1x, medium=2x, high=3x)
5. **Booking (antrian)**: Expired 1 jam jika tidak diambil, auto-promote antrian berikutnya
6. **Verifikasi**: Email WAJIB untuk semua fitur user; Phone WAJIB khusus pinjam buku risk_level `high`
7. **Deposit**: Wajib untuk buku Langka (risk_level = high) — dibayar otomatis dari saldo Wallet (lock balance), bukan transfer manual
8. **Wallet**: Topup via Midtrans (QRIS/Bank Transfer), withdraw dengan approval admin
9. **Review**: Hanya user yang sudah pernah menyelesaikan peminjaman (status `returned`) buku tsb yang bisa memberi ulasan
10. **Scanner**: Device scanner perpustakaan verifikasi QR pengembalian via Sanctum bearer token (lihat `docs/scanner-api.md`)
11. **Mobile App**: Login tanpa username/password — redirect ke web, approve, lalu dapat access + refresh token (lihat `docs/mobile_api.md`, `docs/auth_api.md`)

---

## ⚙️ Setup .env

```env
# Application
APP_NAME=LibraSix
APP_URL=http://localhost:8000
APP_ENV=local
APP_DEBUG=true

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=perpustakaanv2
DB_USERNAME=root
DB_PASSWORD=

# Session & Queue
SESSION_DRIVER=database
SESSION_LIFETIME=120
QUEUE_CONNECTION=database
CACHE_STORE=database

# Mail (optional)
MAIL_MAILER=log

# Twilio SMS (optional — kosongkan untuk mode simulasi OTP)
TWILIO_SID=
TWILIO_TOKEN=
TWILIO_FROM_NUMBER=

# Midtrans (Wallet Topup)
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true

# OAuth (Mobile Login via Web)
OAUTH_CLIENT_ID=librasix-mobile
OAUTH_REDIRECT_URIS=https://library.app/oauth/callback,librasix://oauth/callback
OAUTH_PKCE_REQUIRED=true
OAUTH_CODE_TTL=300
OAUTH_ACCESS_TTL=3600
OAUTH_REFRESH_TTL=7776000
```

---

## 🚀 Setup Project

```bash
# 1. Install dependencies
composer install --prefer-dist
npm install

# 2. Setup environment
cp .env.example .env
php artisan key:generate

# 3. Setup database
# Buat database MySQL: perpustakaanv2
php artisan migrate --force

# 4. Seed data (optional)
php artisan db:seed

# 5. Build frontend
npm run build

# 6. Terbitkan token scanner (untuk device scanner perpustakaan)
php artisan scanner:token --user=<email admin> --label="Gerbang Utama"

# 7. Run server
php artisan serve
```

### Akun Default

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@library.com | password |
| User | user@library.com | password |

> Sumber kebenaran akun seed: `database/seeders/UserSeeder.php`.

---

## 💻 Tech Info

```json
{
    "require": {
        "php": "^8.3",
        "laravel/framework": "^13.0",
        "laravel/sanctum": "^4.0",
        "barryvdh/laravel-dompdf": "^3.1",
        "midtrans/midtrans-php": "^2.6",
        "twilio/sdk": "^8.11"
    }
}
```

- **PHP**: 8.3+
- **Laravel**: 13.x
- **MySQL**: 8.0+
- **Frontend**: TailwindCSS v4, Alpine.js, Chart.js
- **PDF**: barryvdh/laravel-dompdf (laporan, tiket peminjaman)
- **Auth API**: Laravel Sanctum (Personal Access Token — dipakai OAuth mobile & Scanner)
- **Payment**: Midtrans (QRIS, Bank Transfer)

### Models per Modul

| Modul | Model | Tabel |
|-------|-------|-------|
| Catalog | Book | books |
| Catalog | Author | authors |
| Catalog | Publisher | publishers |
| Catalog | Category | categories |
| Loan | BookLoan | book_loans |
| Loan | LoanRequest | loan_requests |
| Loan | Booking | bookings |
| Loan | Wishlist | wishlists |
| Loan | LoanQrVerification | loan_qr_verifications |
| Payment | Wallet | wallets |
| Payment | WalletTransaction | wallet_transactions |
| Payment | Withdrawal | withdrawals |
| Review | Review | reviews |
| User | User | users |
| User | Notification | notifications |

> Model `BookLoan` yang aktif ada di `app/Modules/Loan/Models/BookLoan.php`.

---

## 🌐 Routes Web

### Public

| Method | URL | Controller |
|-------|-----|------------|
| GET | `/` | HomeController@index |
| GET | `/login` | LoginController@showLoginForm |
| POST | `/login` | LoginController@login |
| GET | `/register` | RegisterController@showRegistrationForm |
| POST | `/register` | RegisterController@register |
| GET | `/books` | BookController@index |
| GET | `/books/fetch` | BookController@publicFetch |
| GET | `/books/{slug}` | BookController@show |
| GET | `/books/{slug}/ebook` | BookController@viewEbook (auth) |
| GET | `/books/{slug}/ebook/stream` | BookController@streamEbook (auth, signed) |
| GET | `/authors`, `/authors/fetch` | AuthorController@publicIndex / publicFetch |
| GET | `/publishers` | PublisherController@publicIndex |
| GET | `/categories`, `/categories/fetch`, `/categories/{slug}` | CategoryController |

### Auth (Login Required)

| Method | URL | Nama Route |
|-------|-----|------------|
| POST | `/logout` | logout |
| GET | `/email/verify` | verification.notice |
| GET | `/email/verify/{id}/{hash}` | verification.verify |
| POST | `/email/resend` | verification.resend |
| GET | `/oauth/authorize` | oauth.authorize |
| POST | `/oauth/approve` \| `/oauth/deny` | oauth.approve / oauth.deny |

### User (`user.role` middleware)

| Method | URL | Nama Route |
|-------|-----|------------|
| GET | `/user/dashboard` | user.dashboard |
| GET | `/user/wishlist` | user.wishlist |
| POST | `/books/{book}/wishlist` | user.wishlist.add |
| DELETE | `/wishlist/{wishlist}` | user.wishlist.remove |
| GET | `/user/loans`, `/user/loans/{loan}`, `/user/loans/{loan}/print` | user.loans / loan.show / loan.print |
| POST | `/books/{book}/request` | user.request-loan |
| DELETE | `/books/{book}/request` | user.loan-requests.cancel |
| POST | `/books/{book}/book` | user.book-loan |
| GET | `/user/bookings` | user.bookings |
| POST | `/bookings/{booking}/cancel` | user.booking.cancel |
| PUT | `/loans/{loan}/bookmark` | user.loan.bookmark |
| PUT | `/loans/{loan}/extend` | user.loan.extend |
| POST | `/loans/{loan}/pay-deposit` | user.loan.pay-deposit |
| POST | `/loans/{loan}/pay-fine` | user.loan.pay-fine |
| POST | `/books/{book}/reviews` | user.reviews.store |
| PUT | `/reviews/{review}` | user.reviews.update |
| GET/POST | `/user/wallet/*` | user.wallet.index / topup / payment / check-status / cancel / withdraw |
| GET/PUT | `/user/profile` | user.profile / profile.update |
| GET | `/user/notifications` | user.notifications |
| POST | `/user/notifications/{id}/read` | user.notification.read |
| GET/POST | `/phone-verify*` | user.phone-verify.* |
| GET/POST | `/user/settings/connected-apps*` | user.settings.connected-apps.* (revoke device OAuth) |

### Scanner (device perpustakaan)

| Method | URL | Auth |
|-------|-----|------|
| POST | `/scanner/verify-qr` | Sanctum Bearer token, ability `admin` (lihat `docs/scanner-api.md`) |

### Admin (`admin.web` middleware)

| Method | URL | Nama Route |
|-------|-----|------------|
| GET | `/admin/dashboard` | admin.dashboard |
| Resource | `/admin/books`, `/admin/authors`, `/admin/publishers`, `/admin/categories` | admin.books.* dst |
| GET | `/admin/books/search` | admin.books.search |
| GET | `/admin/loans` | admin.loans.index |
| GET/POST | `/admin/loan-requests*` | admin.loan-requests / approve / reject |
| POST | `/admin/loans/{loan}/return` | admin.loans.return |
| POST | `/admin/loans/{loan}/pay-fine` | admin.loans.pay-fine |
| GET | `/admin/fines` | admin.loans.fines |
| GET/POST | `/admin/bookings*` | admin.bookings / bookings.cancel |
| GET | `/admin/reports/{loans,books,fines,users}` | admin.reports.* |
| GET/POST | `/admin/withdrawals*` | admin.withdrawals.index / approve / reject |
| DELETE | `/admin/reviews/{review}` | admin.reviews.destroy |
| GET | `/admin/reviews` | admin.reviews.index |
| GET | `/admin/users`, `/admin/users/{user}/stats` | admin.users.index / stats |
| GET | `/admin/api/expire-bookings` | admin.api.expire-bookings |

### API (`routes/api.php`, lihat `docs/mobile_api.md` untuk detail lengkap)

| Method | URL | Auth |
|-------|-----|------|
| POST | `/api/midtrans/notification` | Publik (callback server Midtrans) |
| POST | `/api/oauth/token` | Publik, throttle 20/menit |
| POST | `/api/oauth/refresh` | Publik (refresh token), throttle khusus |
| GET | `/api/admin/loans`, `/api/admin/loans/{loan}` | Sanctum + `admin.api`, throttle 30/menit |
| GET | `/api/admin/users`, `/api/admin/users/{user}` | Sanctum + `admin.api`, throttle 30/menit |
| POST | `/api/admin/users/{user}/revoke-devices` | Sanctum + `admin.api`, throttle 30/menit |

---

## 📋 Peraturan Fitur

### 1. Peminjaman

- User HARUS sudah verifikasi email (semua buku); phone verified khusus wajib untuk buku risk_level `high`
- Request via form "Ajukan Peminjaman"
- Admin approve/reject (`LoanController::approveLoan` / `rejectLoan`)
- Loan aktif dengan due_date = loan_date + 7 hari
- Batas peminjaman aktif bersamaan: max 1 buku `high`, max 2 buku `medium`, sisanya `low` (max 5)

### 2. Pengembalian

- User kembalikan ke perpustakaan, verifikasi via scan QR (lihat `docs/scanner-api.md`) atau diproses admin manual
- Sistem hitung denda jika overdue: `hari × late_fee × risk_multiplier`
- Saat return, deposit (jika ada) di-refund otomatis ke wallet kalau buku tidak rusak

### 3. Perpanjangan

- Klik "Perpanjangan" di peminjaman aktif → `LoanController::extendLoan`
- Maks 3 hari, hanya bisa jika ≤1 hari tersisa sebelum due_date
- Tidak bisa jika ada antrian booking aktif untuk buku tsb (`status = waiting`)
- Cooldown 7 hari sebelum bisa extend lagi (dihitung dari `return_date` peminjaman sebelumnya yang pernah di-extend)

### 4. Booking (Antrian)

- Aktif otomatis saat stok = 0 (`LoanController::bookLoan`)
- Prioritas FIFO
- Notifikasi ke user saat stok tersedia
- Expired 1 jam jika tidak diambil (`Booking::expireOldActiveBookings()`, dijalankan scheduler `bookings:expire` tiap menit)

### 5. Wishlist

- Klik icon hati di detail buku
- Bisa add/remove kapan saja, tidak ada batas jumlah

### 6. Bookmark Progress (Ebook)

- Update halaman saat ini di "Peminjaman Saya" → `LoanController::updateBookmark`
- Simpan progress baca (`current_page`, `bookmark_notes`, `last_read_at`)

### 7. Laporan (Admin)

- Menu Laporan: 4 jenis — Peminjaman, Buku, Denda, User
- Format: PDF (barryvdh/laravel-dompdf)
- Filter: rentang tanggal

### 8. Deposit Buku Langka

- Otomatis aktif untuk `risk_level = high`
- Dibayar dari saldo Wallet user (lock balance) via `LoanController::payDeposit` — **bukan** transfer manual bank
- Wallet harus punya saldo cukup, kalau tidak diarahkan topup dulu
- Refund otomatis saat buku dikembalikan dalam kondisi baik (`refundDeposit()`); forfeited kalau rusak/hilang (`forfeitDeposit()`)

### 9. Phone Verification

- OTP 6 digit via Twilio SMS (`SmsService`)
- Mode simulasi otomatis jika `TWILIO_SID` kosong di `.env`
- **Wajib hanya untuk buku Langka** (`risk_level = high`) — bukan syarat semua peminjaman

### 10. Risk Level Buku

| Level | Max Pinjam Aktif | Denda Multiplier | Deposit | Ebook |
|-------|-------------------|-------------------|---------|-------|
| low | 5 | 1x | ❌ | ✅ |
| medium | 2 | 2x | ❌ | ✅ |
| high | 1 | 3x | ✅ | ✅ |

### 11. Ebook

- File disimpan di `storage/app/ebooks/` (private, tidak bisa akses langsung via URL)
- Upload via Admin: form tambah/edit buku (field ebook)
- Akses: Login required, tidak perlu pinjam buku fisik
- Auto-hitung jumlah halaman saat upload
- Display via PDF reader di browser (`books/reader.blade.php`), streaming pakai signed URL

### 12. Wallet & Payment (Midtrans)

- User topup saldo via QRIS atau Bank Transfer (BCA/BNI/BRI/Mandiri/Permata), min Rp10.000 – max Rp1.000.000 per transaksi
- Callback status pembayaran via webhook `POST /midtrans/notification` (dan alias `/api/midtrans/notification`)
- Withdraw: user ajukan, saldo dikunci (`locked_balance`), admin approve/reject di `admin.withdrawals.*`
- Topup pending auto-expired setelah 24 jam (scheduler `hourly()` di `bootstrap/app.php`)

### 13. Review

- Hanya bisa mereview buku yang **sudah pernah selesai dipinjam** (loan dengan `status = returned`)
- Rating 1–5, teks opsional max 500 karakter, difilter kata kasar via `BadWordService`
- Admin bisa hapus review (`admin.reviews.destroy`)

### 14. Mobile App (OAuth2 + PKCE)

- Login mobile tanpa username/password manual — redirect ke web, approve, lalu app dapat `access_token` + `refresh_token`
- Detail lengkap alur, request/response, dan security checklist: lihat `docs/mobile_api.md` dan `docs/auth_api.md`
- User bisa cabut akses device via `/user/settings/connected-apps`
- Command `php artisan oauth:security-report` untuk laporan insiden keamanan (reuse detection dsb)

### 15. Scanner QR (Perpustakaan)

- Device scanner verifikasi QR pengembalian buku di pintu masuk perpustakaan
- Auth via Sanctum Bearer token (ability `admin`), diterbitkan lewat `php artisan scanner:token`
- Detail lengkap: lihat `docs/scanner-api.md`

---

## 📚 Dokumentasi Terkait

| File | Isi |
|------|-----|
| `docs/auth_api.md` | Rencana & alasan desain OAuth2 + PKCE untuk login mobile |
| `docs/mobile_api.md` | Spesifikasi API mobile (OAuth token/refresh, Admin API) |
| `docs/scanner-api.md` | Spesifikasi API scanner QR perpustakaan |
| `ISSUES.md` | Daftar bug/inkonsistensi yang ditemukan saat audit dokumentasi (belum diperbaiki) |
| `AGENTS.md` | Aturan kerja untuk AI coding agent di project ini |

---

*Dokumen ini ditulis ulang berdasarkan audit kode aktual per Agustus 2026. Setiap fitur baru WAJIB didokumentasikan di sini atau di `docs/` terkait — lihat aturan di `AGENTS.md`.*
