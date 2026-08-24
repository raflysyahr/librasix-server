---
date: 2026-05-31
topic: "LibraFlow - Software Design Document (SDD)"
status: draft
---

# Software Design Document — LibraFlow

**Library Management System**

| Metadata | |
|---|---|
| **Project** | LibraFlow |
| **Versi Dokumen** | 1.0 |
| **Tanggal** | 31 Mei 2026 |
| **Framework** | Laravel 13 + PHP 8.3 |
| **Database** | MySQL via Eloquent ORM |
| **Frontend** | TailwindCSS (CDN) + Alpine.js 3.x |
| **Role System** | Dual-role: `admin` dan `user` |
| **Multilingual** | 6 bahasa (EN, ID, JA, KO, MS, ZH) |

---

## Daftar Isi

1. [Executive Summary](#1-executive-summary)
2. [Architecture Overview](#2-architecture-overview)
3. [Sitemap](#3-sitemap)
4. [User Role Matrix](#4-user-role-matrix)
5. [Detail per Halaman](#5-detail-per-halaman)
6. [Menu Documentation](#6-menu-documentation)
7. [Button Documentation](#7-button-documentation)
8. [Form Documentation](#8-form-documentation)
9. [Database Mapping](#9-database-mapping)
10. [Business Rules](#10-business-rules)
11. [Flow Diagram](#11-flow-diagram)
12. [API / AJAX Mapping](#12-api--ajax-mapping)
13. [Technical Debt & Recommendations](#13-technical-debt--recommendations)

---

## 1. Executive Summary

LibraFlow adalah aplikasi **Library Management System (LMS)** berbasis web yang dibangun dengan Laravel 13. Aplikasi ini mengelola siklus hidup penuh operasional perpustakaan digital — mulai dari katalog buku, manajemen anggota, peminjaman, pengembalian, booking/reservasi, wishlist, review & rating, denda, deposit, notifikasi, hingga laporan PDF.

### Fitur Utama

| Fitur | Deskripsi |
|---|---|
| **Katalog Buku** | CRUD buku dengan cover, metadata, risk level, stock tracking |
| **Peminjaman** | User request → Admin approve → Loan active → Return + Fine |
| **Booking / Reservasi** | Antrian booking ketika stok habis, FIFO activation |
| **Deposit** | Deposit untuk buku high-risk, refund/forfeit logic |
| **Ebook** | Upload PDF, auto-detect page count, streaming via signed URL |
| **Wishlist** | Simpan buku favorit untuk dipinjam nanti |
| **Review & Rating** | Rating 1-5, review dengan bad word filtering |
| **Denda** | Fine per-day berdasarkan risk level multiplier |
| **Notifikasi** | Notifikasi in-app untuk berbagai event |
| **Multi Bahasa** | EN, ID, JA, KO, MS, ZH |
| **Laporan PDF** | Export data peminjaman, buku, denda, user |
| **Setup Wizard** | Instalasi multi-step (DB config → Admin → Settings) |
| **Verifikasi Email** | Login flow dengan email verification |
| **Verifikasi Telepon** | WhatsApp OTP via Twilio |

### Arsitektur Singkat

```
Blade View → Route → Controller → Service (optional) → Model → Database
                ↑                        ↑
           Middleware                 BadWordService
         (auth, admin, role,          SmsService
          localization,              
          checkInstalled)
```

---

## 2. Architecture Overview

### 2.1 Stack Teknologi

| Layer | Teknologi |
|---|---|
| **Backend** | Laravel 13 (PHP 8.3+) |
| **Database** | MySQL 8.x |
| **Frontend** | TailwindCSS (CDN) + Alpine.js 3.x + Chart.js |
| **PDF** | barryvdh/laravel-dompdf |
| **OTP** | twilio/sdk (WhatsApp) |
| **CAPTCHA** | josiasmontag/laravel-recaptchav3 |
| **Auth** | Laravel Breeze-style manual, Socialite |
| **Debug** | Laravel Telescope |
| **Build** | Vite |

### 2.2 Pola Arsitektur

**MVC (Model-View-Controller)** dengan variasi:

- **Controllers** — 13 controller, mayoritas fat controllers (bisnis logic langsung di controller, minimal service layer)
- **Models** — 11 model Eloquent dengan relationships, accessors, dan custom methods
- **Views** — 64 blade files dengan layout master `layouts/app.blade.php` dan `layouts/admin.blade.php`
- **Middleware** — 4 custom middleware untuk auth, role, localization, dan install check
- **Services** — 2 service classes (SmsService, BadWordService)
- **Helpers** — AssetHelper untuk URL image/cover

### 2.3 Routing Structure

| File Route | Middleware Group | Jumlah Route |
|---|---|---|
| `routes/web.php` | `web` | ~65 route |
| `routes/setup.php` | **none** (tanpa middleware) | 8 route |
| `routes/console.php` | — | 1 command |

### 2.4 Middleware Pipeline

```
Request → CheckInstalled → Localization → [web group]
                                           ↓
                                    Guest/Auth State
                                           ↓
                              ┌──────────────────┐
                              │    Admin routes   │ → AdminMiddleware
                              │    User routes    │ → UserRoleMiddleware
                              │    Public routes  │ → no role check
                              └──────────────────┘
```

**Rincian Middleware:**

| Middleware | File | Fungsi |
|---|---|---|
| `CheckInstalled` | `app/Http/Middleware/CheckInstalled.php` | Redirect ke `/setup` jika `storage/installed` tidak ada; cek koneksi DB |
| `Localization` | `app/Http/Middleware/Localization.php` | Set locale dari query `?lang=`, session, atau fallback config |
| `AdminMiddleware` | `app/Http/Middleware/AdminMiddleware.php` | Abort 403 jika bukan admin |
| `UserRoleMiddleware` | `app/Http/Middleware/UserRoleMiddleware.php` | Abort 403 jika admin (kebalikan AdminMiddleware) |

### 2.5 Data Flow Utama

**Peminjaman Buku:**
```
User → books.show → "Borrow" button → POST /user/books/{book}/request
  → LoanController@requestLoan
    → Cek: sudah login, email verified, phone verified
    → Cek: stok tersedia
    → Cek: tidak ada loan aktif untuk buku ini
    → Cek: tidak punya overdue
    → Hitung max loan days berdasarkan risk level
    → Buat LoanRequest (status: pending)
    → Kirim Notification ke admin
    → Redirect + flash message

Admin → admin/loans/requests → "Approve"
  → LoanController@approveLoan
    → Kurangi available_stock
    → Buat BookLoan (status: active)
    → Generate loan_code (LN-XXXXX)
    → Jika high-risk: generate deposit_code, set deposit_status='pending'
    → Kirim Notification ke user
    → Redirect

User → Dashboard → Lihat active loans
  → Return buku (Admin):
    → LoanController@returnLoan
    → Hitung denda (jika overdue)
    → Update status 'returned', return_date
    → Jika ada deposit: refund atau forfeit
    → Booking queue: activate next
```

---

## 3. Sitemap

```
LibraFlow
├── 3.1 PUBLIC (tanpa login)
│   ├── Home Page                     / (home)
│   ├── Book Collection               /books (books.index)
│   │   ├── Book Detail              /books/{slug} (books.show)
│   │   └── Ebook Reader             /books/{slug}/ebook (books.ebook)
│   ├── Authors List                  /authors (authors.index)
│   ├── Publishers List               /publishers (publishers.index)
│   ├── Categories List               /categories (categories.index)
│   └── Category Detail              /categories/{slug} (categories.show)
│
├── 3.2 AUTH (guest only)
│   ├── Login                         /login
│   ├── Register                      /register
│   └── Email Verification            /email/verify
│
├── 3.3 USER (role: user)
│   ├── Dashboard                     /user/dashboard
│   ├── My Loans                      /user/loans
│   │   └── Loan Detail              /user/loans/{loan}
│   ├── My Bookings                   /user/bookings
│   ├── Wishlist                      /user/wishlist
│   ├── Profile                       /user/profile
│   ├── Notifications                 /user/notifications
│   └── Phone Verification            /user/phone-verify
│
├── 3.4 ADMIN (role: admin)
│   ├── Dashboard                     /admin/dashboard
│   ├── Books Management              /admin/books
│   │   ├── Create Book              /admin/books/create
│   │   └── Edit Book                /admin/books/{book}/edit
│   ├── Authors Management            /admin/authors
│   │   ├── Create Author            /admin/authors/create
│   │   └── Edit Author              /admin/authors/{author}/edit
│   ├── Publishers Management         /admin/publishers
│   │   ├── Create Publisher          /admin/publishers/create
│   │   └── Edit Publisher           /admin/publishers/{publisher}/edit
│   ├── Categories Management         /admin/categories
│   │   ├── Create Category          /admin/categories/create
│   │   └── Edit Category            /admin/categories/{category}/edit
│   ├── Loan Requests                 /admin/loan-requests
│   ├── All Loans                     /admin/loans
│   ├── Fines                         /admin/fines
│   ├── Bookings                      /admin/bookings
│   ├── Users / Members               /admin/users
│   │   └── User Stats               /admin/users/{user}/stats
│   ├── Reviews Management            /admin/reviews
│   ├── Profile                       /admin/profile
│   ├── Notifications                 /admin/notifications
│   └── Reports (PDF)
│       ├── Loans Report              /admin/reports/loans
│       ├── Books Report              /admin/reports/books
│       ├── Fines Report              /admin/reports/fines
│       └── Users Report              /admin/reports/users
│
├── 3.5 SETUP (instalasi)
│   ├── Database Config               /setup
│   ├── Create Admin                  /setup/admin
│   ├── App Settings                  /setup/settings
│   └── Complete                      /setup/complete
│
└── 3.6 GLOBAL
    ├── Language Switcher             /lang/{locale}
    ├── Logout                        /logout (POST)
    └── Ebook Stream                  /books/{slug}/ebook/stream (signed URL)
```

---

## 4. User Role Matrix

| Feature / Page | Guest | User | Admin |
|---|---|---|---|
| **PUBLIC** | | | |
| Home Page | ✅ | ✅ | ✅ |
| Book Catalog (view) | ✅ | ✅ | ✅ |
| Book Detail (view) | ✅ | ✅ | ✅ |
| Ebook View | — | ✅ | ✅ |
| Authors/Publishers/Categories | ✅ | ✅ | ✅ |
| **AUTH** | | | |
| Login | ✅ | — | — |
| Register | ✅ | — | — |
| **USER** | | | |
| Dashboard | — | ✅ | — |
| Loans (view own) | — | ✅ | — |
| Bookings (view own) | — | ✅ | — |
| Wishlist | — | ✅ | — |
| Profile (edit own) | — | ✅ | ✅ |
| Request Loan | — | ✅ | — |
| Book Loan | — | ✅ | — |
| Cancel Booking | — | ✅ | — |
| Extend Loan | — | ✅ | — |
| Pay Deposit | — | ✅ | — |
| Reviews (create/edit own) | — | ✅ | — |
| Phone Verification | — | ✅ | ✅ |
| **ADMIN** | | | |
| Admin Dashboard | — | — | ✅ |
| CRUD Books | — | — | ✅ |
| CRUD Authors | — | — | ✅ |
| CRUD Publishers | — | — | ✅ |
| CRUD Categories | — | — | ✅ |
| Approve/Reject Loans | — | — | ✅ |
| Return Books | — | — | ✅ |
| Manage Fines | — | — | ✅ |
| View All Members | — | — | ✅ |
| User Statistics | — | — | ✅ |
| Manage Reviews (delete) | — | — | ✅ |
| Manage Reports (PDF) | — | — | ✅ |
| View/Manage Bookings | — | — | ✅ |
| **SETUP** | ✅* | ✅* | ✅* |

> \* Setup hanya bisa diakses sebelum instalasi selesai (sebelum `storage/installed` dibuat)

---

## 5. Detail per Halaman

### 5.1 Layout Master

#### `layouts/app.blade.php` — **Master Layout (654 baris)**

| Aspek | Detail |
|---|---|
| **File** | `resources/views/layouts/app.blade.php` |
| **Fungsi** | Layout utama untuk seluruh halaman aplikasi. Berisi navbar global, flash messages, footer, dan modal global. |

**Components yang di-load:**
- `x-assets.fonts` — Google Fonts (DM Sans, Playfair Display)
- `x-assets.tailwind` — TailwindCSS CDN + custom config
- `x-assets.alpine` — Alpine.js 3.x
- `x-assets.chart` — Chart.js

**Sections:**
- `@yield('title')` — Page title (default: config app name)
- `@yield('content')` — Main page content
- `@stack('scripts')` — Page-specific scripts
- `@yield("scripts")` — Head scripts (reCAPTCHA init)

**Global Elements:**
- **Navbar** — Sticky top, logo + app name, navigation links, dark mode toggle, notifications dropdown, user menu dropdown (login/logout)
- **Flat Navigation Bar** — Secondary nav bar (tampil hanya di home & books pages) dengan link: Home, Book Collection, Bookings, Wishlist, Notifications, Loans
- **Flash Messages** — Success (hijau) dan Error (merah) toast, auto-hide 4 detik, animasi slide-in
- **Footer** — Logo + app name, navigation links, contact info, copyright, language switcher dropdown (6 bahasa)
- **Dark Mode** — Toggle dengan Alpine.js, persist di localStorage
- **Notification Modal** — Global modal untuk sukses/gagal
- **Alert Modal** — Alpine.js component untuk alert dialog

**JavaScript Functions (global):**
| Function | Trigger | Purpose |
|---|---|---|
| `alertModal()` | Alpine.js init | Return Alpine data object untuk alert dialog |
| `window.showAlert(title, message)` | Any event | Dispatch custom event `show-alert` |
| `showNotificationModal(success, message)` | AJAX response | Show modal dengan icon success/failed, auto-close 3 detik |
| `markAsRead(id, actionUrl)` | Click notification | POST mark notif read, redirect ke action_url |
| `refreshCaptcha(key)` | Button click | Refresh captcha image |
| `updateBookmark(loanId, form)` | Form submit | AJAX PUT update bookmark, show notification |
| `checkUsername(username)` | Input event | AJAX GET check username availability |

#### `layouts/admin.blade.php` — **Admin Layout (80 baris)**

| Aspek | Detail |
|---|---|
| **File** | `resources/views/layouts/admin.blade.php` |
| **Fungsi** | Extension dari `app.blade.php`. Tambahkan sidebar kiri untuk navigasi admin. |

**Sidebar Menu:**
| Menu | Route | Badge |
|---|---|---|
| Dashboard | `admin.dashboard` | — |
| 📚 Books | `admin.books.*` | — |
| 👥 Authors | `admin.authors.*` | — |
| 🏢 Publishers | `admin.publishers.*` | — |
| 🏷 Categories | `admin.categories.*` | — |
| 📋 Loan Requests | `admin.loan-requests` | Pending count |
| 📅 All Loans | `admin.loans.*` | Active count |
| 📖 Bookings | `admin.bookings` | Booking count |
| 👤 Members | `admin.users.*` | — |

**Variabel shared ke sidebar:**
- `$pendingCount` — waiting loan requests
- `$activeLoansCount` — active + overdue loans
- `$bookingCount` — waiting + active bookings

---

### 5.2 Public Pages

#### Home Page (`home.blade.php` — 212 baris)

| Aspek | Detail |
|---|---|
| **Route** | `/` (name: `home`) |
| **Controller** | `HomeController@index` |
| **Data** | `$userCount`, `$bookCount`, `$loanCount`, `$listBookOverview` (6), `$listBook` (12 latest), `$listCategory` (6), `$listAuthor` (6) |

**Sections:**
1. **Hero** — Badge "Online Library", headline, CTA buttons (Explore Books, Register Free), stats (Books+, Members+, Loans+), book covers grid (3 kolom, 6 buku, staggered)
2. **Search Bar** — Dark section dengan search input + quick category filters
3. **Popular Books** — Grid 2-6 kolom, book cards dengan cover, hover effect, category badge, availability badge
4. **Categories** — Grid 2-8 kolom, card per kategori dengan color swatch, buku count
5. **Authors** — Grid 2-5 kolom, author card dengan foto/initial, bio, books count
6. **CTA** — Guest-only section: "Join LibraFlow today" with register button

#### Book Collection (`books/index.blade.php` — 537 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET `/books` (name: `books.index`) |
| **Controller** | `BookController@index` |
| **Data** | `$books` (paginated 4/page), `$categories`, `$authors`, `$publishers` |
| **Middleware** | — (public) |

**Layout:**
- **Sidebar Filters** (left, collapsible di mobile): Search input, Category radio, Author select, Publisher select, Available only checkbox, Risk level radio, Clear filters button
- **Main Grid** (flex-1): Grid 2-5 kolom book cards, pagination di bawah

**JavaScript (AJAX):**
- `fetchUrl = route('books.fetch')`
- Filter change → AJAX fetch → update grid + pagination + URL (pushState)
- Debounce 300ms pada search
- Abort controller untuk cancel previous request
- Popstate handler untuk browser back/forward

#### Book Detail (`books/show.blade.php` — 482 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET `/books/{book:slug}` (name: `books.show`) |
| **Controller** | `BookController@show` |
| **Data** | `$book`, `$relatedBooks`, `$userReview`, `$hasReturned`, `$reviews`, `$averageRating`, `$activeLoan`, `$pendingRequest`, `$userBooking`, `$hasWaitingQueue`, `$inWishlist` |

**Layout:**
- **Left Column:** Cover image large + availability badge
- **Right Column:** Category + risk badge, rating stars, ISBN + shelf location, title, author info, book details grid (publisher, year, language, pages, stock, fine, replacement, borrowers count), dimensions grid, synopsis, ebook button (if exists)
- **Action Buttons** — Conditional berdasarkan state:

| State | Action |
|---|---|
| **Guest** | "Login to Borrow" button |
| **Admin** | Edit + Delete buttons |
| **User + Active Loan** | Bookmark form + extend button |
| **User + Booking** | "Cancel Booking" button |
| **User + Pending Request** | "Cancel Request" button |
| **User + Available + No Queue** | "Borrow" button (POST /request) |
| **User + No Stock / Has Queue** | "Queue Booking" button OR "Join Waiting Queue" |
| **User + Not in Wishlist** | ❤️ Add to Wishlist |
| **User + In Wishlist** | 💔 Remove from Wishlist |

- **Review Section** (if user has returned the book): Rating 1-5 stars, review text, submit
- **Reviews List** — Per review: user avatar + name, rating stars, review text, relative date
- **Related Books** — From same author, 4 books max
- **Borrowers Modal** — `<dialog>` showing total borrowers count
- **Delete Modal** — Confirmation for admin delete

**Conditional Logic (most complex view in app):**

Book detail memiliki 6+ state berbeda untuk action buttons, tergantung kombinasi: (1) stok tersedia, (2) user punya loan aktif, (3) user punya booking, (4) user punya pending request, (5) ada antrian booking, (6) ada di wishlist.

---

### 5.3 Auth Pages

#### Login (`auth/login.blade.php` — 122 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET/POST `/login` (name: `login`) |
| **Controller** | `LoginController@login` |
| **Middleware** | `guest` |
| **Validation** | reCAPTCHA v3 (score 0.7), IP rate limit (20/10 menit), attempt lock (5 attempts → 1 menit lock) |
| **Fields** | `login` (email atau username), `password`, `remember` checkbox |

#### Register (`auth/register.blade.php` — 117 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET/POST `/register` (name: `register`) |
| **Controller** | `RegisterController@register` |
| **Middleware** | `guest` |
| **Validation** | reCAPTCHA v3, `username` (unique, alpha_dash, max:50), `name` (max:100), `email` (unique), `password` (min:8, confirmed), form_time anti-bot (< 3 detik = too fast) |
| **Fields** | `name`, `username`, `email`, `password`, `password_confirmation`, `form_time` |

#### Verify Email (`auth/verify.blade.php` — 38 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET `/email/verify` (name: `verification.notice`) |
| **Controller** | `VerificationController@show` |
| **Content** | Info bahwa email verifikasi sudah dikirim, link resend, link back to home |

---

### 5.4 User Pages

#### User Dashboard (`user/dashboard.blade.php` — 264 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET `/user/dashboard` (name: `user.dashboard`) |
| **Controller** | `LoanController@userDashboard` |
| **Middleware** | `auth`, `verified`, `user.role` |

**Stats Cards:** Total Loans, Overdue, Bookings, Bookmarks, Wishlist
**Sections:** Active Loans list (with bookmark progress bar), Bookings list, Bookmarks section, Wishlist quick view

#### User Loans (`user/loans.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/user/loans` (name: `user.loans`) |
| **Controller** | `LoanController@userLoans` |
| **Tabs** | All, Active, Overdue, Returned, Lost |

#### User Loan Detail (`user/loan-detail.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/user/loans/{loan}` (name: `user.loan.show`) |
| **Controller** | `LoanController@userLoanDetail` |

Extended loan detail dengan bookmark form, reading progress, extend button, fine info, deposit info.

#### User Bookings (`user/bookings.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/user/bookings` (name: `user.bookings`) |
| **Controller** | `LoanController@userBookings` |

List semua booking user dengan status (waiting/active/expired), cancel button untuk yang masih waiting.

#### User Profile (`user/profile.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET/PUT `/user/profile` (name: `user.profile` / `user.profile.update`) |
| **Controller** | `HomeController@profile` / `HomeController@updateProfile` |
| **Fields** | `name`, `username`, `phone`, `address`, `avatar` (image, max 1MB), `password` (nullable, min:8, confirmed) |

**JS:** `checkUsername()` — AJAX real-time username availability check.

#### User Wishlist (`user/wishlist.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/user/wishlist` (name: `user.wishlist`) |
| **Actions** | Remove from wishlist (DELETE) |

#### User Notifications (`user/notifications.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/user/notifications` (name: `user.notifications`) |
| **Data** | Paginated 20 notifications |

#### Phone Verify (`user/phone-verify.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/user/phone-verify` (name: `user.phone-verify`) |
| **Controller** | `PhoneVerificationController` |
| **Steps** | Input phone → Send OTP → Verify code |
| **Actions** | Send code (POST, throttle 5/1 menit), Verify (POST), Resend |

---

### 5.5 Admin Pages

#### Admin Dashboard (`admin/dashboard.blade.php` — 471 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/dashboard` (name: `admin.dashboard`) |
| **Controller** | `AdminController@dashboard` |

**Sections:**
1. **Alert Panels** — Overdue loans (red), Due today (amber)
2. **Quick Actions Grid** — Add Book, Add Author, Add Publisher, Add Category, Loan Requests (with pending badge), Bookings (with count badge), Manage Reviews, PDF Reports
3. **Stats Cards** — Total Books (📚), Active Members (👥), Borrowed (📖), Overdue (⚠️)
4. **Fines & Requests** — Total unpaid fines, loan requests count, available books, member registration
5. **Charts** — Line chart (monthly loans, 12 bulan), Doughnut chart (books per category)
6. **Recent Loans Table** — 5 latest loans with return button
7. **PDF Report Modal** — Links to 4 report types
8. **Return Confirmation Modal** — Return book flow

#### Admin Books (`admin/books/index.blade.php` — 390 baris)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/books` (name: `admin.books.index`) |
| **Controller** | `BookController@index` |

**Server-side rendering** dengan **client-side search/filter** via JavaScript:
- All books loaded as JSON (limited to 200) in `<script>` tag
- Client-side filtering + pagination
- Fallback to AJAX (`admin.books.search`) jika hasil > 200 atau search query >= 3 karakter

**Columns:** Book (cover + title + author + ISBN), Publisher, Category, Year, Stock (available/total), Risk, Labels (featured/active/out of stock), Actions (edit/delete)

#### Admin Books Create (`admin/books/create.blade.php` — 409 baris)

Form besar (paling kompleks) dengan sections:
- **Basic Info:** title, ISBN, language, synopsis
- **Relations:** author, publisher, category (selects)
- **Publication:** year, pages, ebook_pages, edition, stock, weight/width/length, fine, shelf location, risk level, replacement price
- **Options:** is_featured, is_active checkboxes
- **Cover:** Upload file OR URL input + preview
- **Ebook:** Upload PDF + auto-detect pages via pdf.js (client-side)

#### Admin Loan Requests (`admin/loans/requests.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/loan-requests` (name: `admin.loan-requests`) |
| **Actions** | Approve (POST) / Reject (POST with reason) |

Columns: Book + Cover, Member, Request date, Status, Actions (Approve/Reject buttons)

#### Admin Loans (`admin/loans/index.blade.php` — 426 baris)

Client-side search/filter JavaScript (sama pola dengan admin books):
- All loans loaded as JSON (limited to 200)
- Filter by member name, status (active/overdue/returned)

**Columns:** Loan code, Member (avatar + name), Book (title + author), Borrow date, Due date, Fine, Deposit, Status, Action (Return button)

#### Admin Users (`admin/users/index.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/users` (name: `admin.users.index`) |
| **Controller** | `AdminController@users` |
| **Search** | By name/email |
| **Data** | Each user with `loans_count`, `active_loans_count`, `overdue_loans_count` |

#### User Stats (`admin/users/stats.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/users/{user}/stats` (name: `admin.users.stats`) |

**Stats:** Total loans, Completed, Returned on time, Late returns, Total fines paid/unpaid
**Chart:** Monthly borrowing (6 months bar chart)
**Table:** Loan history with pagination

#### Admin Fines (`admin/loans/fines.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/fines` (name: `admin.loans.fines`) |
| **Actions** | Pay fine (POST) — mark as paid |

#### Admin Bookings (`admin/bookings/index.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/bookings` (name: `admin.bookings`) |
| **Actions** | Cancel booking (POST) |

#### Admin Reviews (`admin/reviews/index.blade.php`)

| Aspek | Detail |
|---|---|
| **Route** | GET `/admin/reviews` (name: `admin.reviews.index`) |
| **Controller** | `AdminController@adminReviews` |
| **Filters** | Search (book title/user name/username), filter (all/flagged/normal) |
| **Actions** | Delete review |

#### Admin Reports (`admin/reports/{type}.blade.php`)

4 halaman report untuk **PDF generation** via DomPDF:
- `loans.blade.php` — laporan peminjaman
- `books.blade.php` — laporan buku
- `fines.blade.php` — laporan denda
- `users.blade.php` — laporan user

---

### 5.6 Setup Pages (4 halaman)

Setup pages menggunakan **HTML/CSS standalone** (tidak menggunakan layout master) dengan JavaScript fetch API untuk submit form async.

| Page | Route | Fungsi |
|---|---|---|
| **DB Config** | `/setup` | Input database credentials, test connection, save to .env |
| **Create Admin** | `/setup/admin` | Run migrations + seeders, create admin user |
| **App Settings** | `/setup/settings` | App name, logo, favicon upload |
| **Complete** | `/setup/complete` | Success page, links to Home / Login |

---

### 5.7 Error Pages

| File | Status | Content |
|---|---|---|
| `errors/403.blade.php` | 403 | "Akses Ditolak" |
| `errors/404.blade.php` | 404 | "Halaman Tidak Ditemukan" |
| `errors/500.blade.php` | 500 | "Terjadi Kesalahan" |

---

## 6. Menu Documentation

### 6.1 Navbar Menu (layouts/app.blade.php)

| Menu | Route | Visible To | Notes |
|---|---|---|---|
| Dashboard | `user.dashboard` | All auth | Link ke user dashboard |
| Book Collection | `books.index` | All (including guest) | — |
| Admin Dashboard | `admin.dashboard` | Admin only | — |
| My Bookings | `user.bookings` | User only | — |
| My Loans | `user.loans` | User only | — |
| Notifications | `user.notifications` | All auth | — |

### 6.2 Flat Navigation Bar (app.blade.php, conditional)

| Menu | Route | Visible To |
|---|---|---|
| Home | `home` | All (halaman home & books) |
| Book Collection | `books.index` | All |
| Booking | `user.bookings` | User |
| Wishlist | `user.wishlist` | User |
| Notifications | `user.notifications` | User |
| Loans | `user.loans` | User |

### 6.3 User Dropdown Menu (app.blade.php)

| Menu | Route |
|---|---|
| Dashboard | `user.dashboard` or `admin.dashboard` |
| Profile | `user.profile` or `admin.profile` |
| Verify Phone | `user.phone-verify` (only if not verified) |
| Logout | `logout` (POST) |

### 6.4 Admin Sidebar (layouts/admin.blade.php)

Full sidebar menu tercantum di section 5.1.

---

## 7. Button Documentation

### 7.1 Global Buttons

| Tombol | Text Key | Action | Route/Method | Visible To |
|---|---|---|---|---|
| Login | `nav_login` | Redirect | `/login` | Guest |
| Register | `nav_register` | Redirect | `/register` | Guest |
| Logout | `nav_logout` | POST form | `/logout` (POST) | Auth |
| Notification Bell | — | Toggle dropdown | — | Auth |
| Dark Mode Toggle | — | Toggle class | — | All |
| Language Switcher | — | Toggle dropdown | `/lang/{locale}` | All |

### 7.2 Home Page Buttons

| Tombol | Text Key | Action | Route |
|---|---|---|---|
| Explore Books | `home_explore_books` | Redirect | `/books` |
| Register Free | `home_register_free` | Redirect | `/register` |
| Search | `home_search_button` | Submit form | `/books?search=...` |
| View All | `home_view_all` | Redirect | `/books` |

### 7.3 Book Detail Buttons

| Tombol | Trigger | Route/Method | Notes |
|---|---|---|---|
| Borrow / Pinjam | Click | POST `/user/books/{book}/request` | Throttle: 10/min |
| Book / Reservasi | Click | POST `/user/books/{book}/book` | Throttle: 10/min |
| Cancel Booking | Click | POST `/user/bookings/{booking}/cancel` | — |
| Cancel Request | Click | DELETE `/user/books/{book}/request` | — |
| Extend Loan | Click | PUT `/user/loans/{loan}/extend` | H-1, max 1x, cooldown 7 hari |
| Pay Deposit | Click | POST `/user/loans/{loan}/pay-deposit` | — |
| Save Bookmark | Click | PUT `/user/loans/{loan}/bookmark` | AJAX |
| Add Wishlist ❤️ | Click | POST `/user/books/{book}/wishlist` | — |
| Remove Wishlist 💔 | Click | DELETE `/user/wishlist/{wishlist}` | — |
| Submit Review | Click | POST `/user/books/{book}/reviews` | Throttle: 10/min |
| Read Ebook | Click | Redirect | `/books/{slug}/ebook` |

### 7.4 Admin Buttons

| Tombol | Route/Method | Notes |
|---|---|---|
| Add Book | `admin.books.create` | — |
| Edit Book | `admin.books.edit` | Pencil icon |
| Delete Book | `admin.books.destroy` (DELETE) | With stock check |
| Approve Loan | `admin.loan-requests.approve` (POST) | Creates BookLoan |
| Reject Loan | `admin.loan-requests.reject` (POST) | With admin_note |
| Return Book | `admin.loans.return` (POST) | Hitung fine jika overdue |
| Pay Fine | `admin.loans.pay-fine` (POST) | Mark fine_paid = true |
| Cancel Booking (Admin) | `admin.bookings.cancel` (POST) | By admin |
| Delete Review (Admin) | `admin.reviews.destroy` (DELETE) | — |
| Reports (PDF) | `admin.reports.{type}` | Download PDF |

---

## 8. Form Documentation

### 8.1 Login Form

| Field | Type | Required | Validation | Default |
|---|---|---|---|---|
| `login` | text | ✅ | required | — |
| `password` | password | ✅ | required | — |
| `remember` | checkbox | — | — | — |
| `g-recaptcha-response` | hidden | ✅ | recaptchav3 (score 0.7) | — |

**Business Logic:**
- Login field bisa email atau username (auto-detect via `filter_var`)
- Rate limit: 5 attempts → 1 menit lock
- IP rate limit: 20 attempts → blocked (cache 10 menit)
- Role-based redirect: admin → `admin.dashboard`, user → `home`

### 8.2 Register Form

| Field | Type | Required | Validation | Default |
|---|---|---|---|---|
| `name` | text | ✅ | max:100 | — |
| `username` | text | ✅ | unique:users, alpha_dash, max:50 | — |
| `email` | email | ✅ | unique:users | — |
| `password` | password | ✅ | min:8, confirmed | — |
| `password_confirmation` | password | ✅ | — | — |
| `form_time` | hidden | ✅ | anti-bot (< 3 detik = too fast) | `time()` |

### 8.3 Book Create/Edit Form (paling kompleks)

| Field | Type | Required | Validation | Default |
|---|---|---|---|---|
| `title` | text | ✅ | max:255 | — |
| `isbn` | text | — | unique, max:20 | — |
| `author_id` | select | ✅ | exists:authors,id | — |
| `publisher_id` | select | ✅ | exists:publishers,id | — |
| `category_id` | select | ✅ | exists:categories,id | — |
| `publish_year` | number | ✅ | integer, min:1000, max:Y+1 | current year |
| `stock` | number | ✅ | integer, min:1 | 1 |
| `cover` | file | — | image, max:2MB | — |
| `cover_url` | url | — | url, max:2048 | — |
| `ebook` | file | — | pdf, max:50MB | — |
| `synopsis` | textarea | — | max:1000 | — |
| `total_pages` | number | — | integer, min:1 | — |
| `language` | select | — | max:50 | Indonesia |
| `edition` | text | — | max:50 | — |
| `weight` | number | — | numeric, min:0 | — |
| `width` | number | — | numeric, min:0 | — |
| `length` | number | — | numeric, min:0 | — |
| `shelf_location` | text | — | max:20 | — |
| `late_fee_per_day` | number | — | integer, min:0 | 1000 |
| `replacement_price` | number | — | integer, min:0 | late_fee * 100 |
| `risk_level` | select | — | — | low |
| `is_active` | checkbox | — | boolean | true |
| `is_featured` | checkbox | — | boolean | false |
| `ebook_pages` | number | — | integer, min:1 | auto-detect from PDF |

### 8.4 Author Create/Edit Form

| Field | Type | Required | Validation |
|---|---|---|---|
| `name` | text | ✅ | max:100 |
| `bio` | textarea | — | — |
| `photo` | file | — | image (jika source = file) |
| `photo_url` | url | — | url (jika source = url) |
| `photo_source` | radio | — | file / url / keep |

### 8.5 Publisher Create/Edit Form

| Field | Type | Required | Validation |
|---|---|---|---|
| `name` | text | ✅ | max:100 |
| `city` | text | — | max:100 |
| `website` | url | — | url, max:255 |

### 8.6 Category Create/Edit Form

| Field | Type | Required | Validation |
|---|---|---|---|
| `name` | text | ✅ | max:100 |
| `color` | color | ✅ | — (picker + 8 preset swatches) |
| `description` | textarea | — | — |

### 8.7 Profile Form (User & Admin)

| Field | Type | Required | Validation |
|---|---|---|---|
| `name` | text | ✅ | max:100 |
| `username` | text | — | unique:users (exclude self), alpha_dash, max:50 |
| `phone` | text | — | max:20 |
| `address` | textarea | — | max:500 |
| `avatar` | file | — | image, max:1MB |
| `old_password` | password | if new_password | — |
| `new_password` | password | — | min:8, different:old_password |

### 8.8 Phone Verification Form

| Field | Type | Required | Validation |
|---|---|---|---|
| `phone` | text | ✅ (send) | min:10, max:20 |
| `code` | text | ✅ (verify) | size:6 |

---

## 9. Database Mapping

### 9.1 Entity Relationship Diagram (Text)

```
users
  ├── id (PK)
  ├── username (UQ)
  ├── email (UQ)
  ├── password
  ├── role (enum: admin|user)
  ├── avatar, phone, address
  ├── phone_verified, phone_verify_code, phone_verify_expires_at
  ├── is_active, email_verified_at
  │
  ├──< book_loans (user_id FK)
  │     ├── loan_code (UQ), loan_date, due_date, return_date
  │     ├── status (enum: pending|active|returned|overdue|lost)
  │     ├── fine_amount, fine_paid
  │     ├── deposit_status, deposit_code, deposit_amount
  │     ├── current_page, total_pages, bookmark_notes, last_read_at
  │     ├── is_extended, extended_at, loan_duration_days
  │     └──> books (book_id FK)
  │
  ├──< loan_requests (user_id FK)
  │     ├── status (enum: pending|approved|rejected|cancelled)
  │     ├── reason, admin_note
  │     └──> books (book_id FK)
  │
  ├──< bookings (user_id FK)
  │     ├── status (enum: waiting|active|expired|completed|cancelled)
  │     ├── expires_at, activated_at
  │     └──> books (book_id FK)
  │
  ├──< reviews (user_id FK)
  │     ├── rating (1-5), review, is_flagged
  │     └──> books (book_id FK) — UQ(user_id, book_id)
  │
  ├──< wishlists (user_id FK)
  │     └──> books (book_id FK) — UQ(user_id, book_id)
  │
  └──< notifications (user_id FK)
        ├── title, message, type, icon
        ├── is_read, action_url

authors
  └──< books (author_id FK)

publishers
  └──< books (publisher_id FK)

categories
  └──< books (category_id FK)
```

### 9.2 UI Field → Database Mapping

| UI Field | Table | Column |
|---|---|---|
| Book Title | `books` | `title` |
| ISBN | `books` | `isbn` |
| Author | `authors` | `name` (relasi via `author_id`) |
| Publisher | `publishers` | `name` (relasi via `publisher_id`) |
| Category | `categories` | `name` (relasi via `category_id`) |
| Cover Image | `books` | `cover` |
| Stock | `books` | `stock` / `available_stock` |
| Risk Level | `books` | `risk_level` |
| Fine Per Day | `books` | `late_fee_per_day` |
| Shelf Location | `books` | `shelf_location` |
| Loan Code | `book_loans` | `loan_code` |
| Loan Status | `book_loans` | `status` |
| Fine Amount | `book_loans` | `fine_amount` |
| Deposit Status | `book_loans` | `deposit_status` |
| Reading Progress | `book_loans` | `current_page` / `total_pages` |
| User Name | `users` | `name` |
| User Role | `users` | `role` |
| Avatar | `users` | `avatar` |
| Review Rating | `reviews` | `rating` |
| Review Text | `reviews` | `review` |
| Notification Title | `notifications` | `title` |
| Booking Status | `bookings` | `status` |

---

## 10. Business Rules

### 10.1 Authentication & Security

1. **Login Rate Limit:** 5 failed attempts → lock 1 menit; IP-based 20 attempts → lock 10 menit
2. **Password Policy:** Minimum 8 karakter, konfirmasi wajib
3. **Email Verification:** Wajib sebelum bisa mengakses user routes (`verified` middleware)
4. **Phone Verification:** Opsional, tapi button di navbar muncul jika belum verifikasi
5. **reCAPTCHA v3:** Di login dan register dengan minimum score 0.7
6. **Anti-Bot Register:** Hidden field `form_time` — jika diisi < 3 detik, dianggap bot
7. **Ebook Access:** Stream via signed URL, expire 2 jam

### 10.2 Book & Risk Rules

| Risk Level | Label | Max Loan Days | Fine Multiplier | Deposit Required |
|---|---|---|---|---|
| `low` | Umum | 5 hari | 1x | ❌ |
| `medium` | Terbatas | 2 hari | 2x | ❌ |
| `high` | Langka | 1 hari | 3x | ✅ (sebesar replacement_price) |

### 10.3 Loan Rules

1. **Loan Duration:** Ditentukan oleh `risk_level` (1/2/5 hari) + `loan_duration_days` di book_loans
2. **Loan Code Format:** `LN-` + `strtoupper(uniqid())`
3. **Overdue Fine:** `days_overdue × late_fee_per_day × fine_multiplier`
4. **Extension:** Hanya 1x per loan, +3 hari, syarat: H-1 atau kurang, tidak ada antrian booking, cooldown 7 hari
5. **Max Active Loans:** Tidak ada batas eksplisit (hanya cek duplicate book)
6. **Cannot Borrow If:** Sudah meminjam buku yang sama (active/overdue), atau punya overdue
7. **Loan Request Required:** Semua peminjaman harus melalui request → approve flow

### 10.4 Booking (Reservation) Rules

1. **Booking dibuat ketika** stok habis (`available_stock = 0`) ATAU ada antrian (`hasWaitingQueue`)
2. **Antrian FIFO:** `activateNextInQueue()` otomatis mengaktifkan booking berikutnya ketika stok tersedia
3. **Booking Expiry:** Booking active expires dalam 1 jam (`expires_at`)
4. **Auto-Cleanup:** `expireOldActiveBookings()` — cron/trigger mengubah expired booking dan cascade activate next
5. **Duplicate Check:** Unique constraint `(user_id, book_id)` — 1 user hanya bisa 1 booking per buku

### 10.5 Deposit Rules

1. **High-risk books** memerlukan deposit sebesar `replacement_price`
2. **Flow:** Loan approved → deposit_code generated → user pays → admin marks paid → loan active
3. **Return Flow:**
   - Buku dikembalikan baik → deposit refunded
   - Buku rusak/hilang → deposit forfeited
4. **Cannot return** high-risk book if deposit not paid

### 10.6 Review Rules

1. **Hanya user yang sudah pernah meminjam dan mengembalikan** buku yang bisa review
2. **Satu user hanya bisa 1 review per buku** (unique constraint)
3. **Bad Word Filtering:** `BadWordService` mendeteksi kata kotor → `is_flagged = true`
4. **Admin bisa menghapus** review flagged atau normal
5. **Rating** 1-5 (integer)

### 10.7 Stock Management

1. **Borrow:** `available_stock--` ketika loan approved
2. **Return:** `available_stock++` ketika buku dikembalikan
3. **Cannot delete book** if has active/overdue loans
4. **Cannot delete author/publisher/category** if still has related books

### 10.8 Notification Rules

1. **Events that trigger notifications:**
   - Loan request submitted → notify admin
   - Loan approved → notify user
   - Loan rejected → notify user with reason
   - Book returned → notify user
   - Booking activated → notify user
   - Booking expired → notify user
   - Fine imposed → notify user
   - Deposit status change → notify user

### 10.9 Conditional Rendering Rules

1. **Navbar Flat Nav** hanya muncul di halaman `home` dan `books.*`
2. **Phone Verify link** di user dropdown hanya jika `!auth()->user()->phone_verified`
3. **Admin vs User menu** di navbar dan dropdown berdasarkan `auth()->user()->isAdmin()`
4. **Book detail action buttons** memiliki 6+ state berbeda (lihat section 5.2)
5. **Sidebar badges** (pending, active, booking counts) — hanya muncul jika > 0

---

## 11. Flow Diagram

### 11.1 Authentication Flow

```
                  ┌──────────────┐
                  │  Visit Site   │
                  └──────┬───────┘
                         │
                  ┌──────▼───────┐
                  │ Check        │
                  │ Installed?   │──── No ──▶ /setup
                  └──────┬───────┘
                         │ Yes
                  ┌──────▼───────┐
                  │  Home Page    │
                  └──────┬───────┘
                         │ Click Login
                  ┌──────▼───────┐
                  │  /login       │
                  │  Form Input   │
                  └──────┬───────┘
                         │ Submit
                  ┌──────▼───────┐
                  │ Validate:     │
                  │ • reCAPTCHA   │
                  │ • credentials │
                  │ • rate limit  │
                  └──────┬───────┘
                         │
              ┌──────────┴──────────┐
              │                     │
         Success                Failed
              │                     │
     ┌────────▼────────┐    ┌──────▼──────┐
     │ Role Check       │    │ Show Error  │
     │ • admin → admin  │    │ + attempts  │
     │   dashboard      │    │ remaining   │
     │ • user → home    │    └──────┬──────┘
     └────────┬────────┘           │
              │                    Retry
         ┌────▼────┐
         │ Email   │
         │ Verify? │──No──▶ /email/verify
         └────┬────┘
              │ Yes
         ┌────▼────┐
         │ Access  │
         │ App     │
         └─────────┘
```

### 11.2 Borrowing Flow

```
User                        Admin                       System
  │                           │                           │
  ├─ View book detail ────────┤                           │
  │                           │                           │
  ├─ Click "Borrow" ──────────┤                           │
  │  POST /request            │                           │
  │                           │                           │
  │◄── Validation Error ──────┼──── Cek: login?           │
  │     or success            │     verified?             │
  │                           │     phone?                │
  │                           │     duplicate loan?       │
  │                           │     overdue?              │
  │                           │     stock ada?            │
  │                           │                           │
  │◄── "Menunggu approval" ───┼──── Buat LoanRequest ─────┤
  │                           │     (status: pending)     │
  │                           │                           │
  │                           ├─ View requests ───────────┤
  │                           │                           │
  │                           ├─ Click "Approve" ────────┤
  │                           │  POST /loan/approve       │
  │                           │                           │
  │◄── Notif: Approved ───────┼──── Kurangi stock ───────┤
  │                           │     Buat BookLoan         │
  │                           │     (status: active)      │
  │                           │     Generate loan_code    │
  │                           │                           │
  │   ┌── High Risk? ─────────┤     Generate deposit      │
  │   │   Yes                 │     Set pending deposit   │
  │   │                       │                           │
  │   ├─ Bayar Deposit ───────┤                           │
  │   │  POST /pay-deposit    │                           │
  │   │                       │                           │
  │   │◄── Admin set paid ────┤                           │
  │   │                       │                           │
  │   └── No ─────────────────┤                           │
  │                           │                           │
  ├─ Baca Buku ───────────────┤                           │
  │  • Bookmark progress      │                           │
  │  • Extend (max 1x)        │                           │
  │                           │                           │
  ├─ Kembalikan Buku ─────────┤                           │
  │                           │                           │
  │                           ├─ Click "Return" ─────────┤
  │                           │  POST /loan/return        │
  │                           │                           │
  │◄── Notif: Returned ───────┼──── Hitung denda ────────┤
  │     + Fine (if overdue)   │     Tambah stock          │
  │                           │     Update status         │
  │                           │     Refund/forfeit dep.   │
  │                           │     Activate next booking │
  │                           │                           │
  └───────────────────────────┴───────────────────────────┘
```

### 11.3 Booking (Reservation) Flow

```
User                     System
  │                        │
  ├─ Stock habis ──────────┤
  │  atau ada antrian      │
  │                        │
  ├─ Click "Queue Booking" │
  │  POST /book            │
  │                        │
  │◄── Booking Created ────┤
  │    (status: waiting)   │
  │                        │
  │                        ├─ When stock becomes available
  │                        │  (from return or cancel):
  │                        │  → activateNextInQueue()
  │                        │  → status: active
  │                        │  → expires_at: +1 jam
  │                        │  → Notify user
  │                        │
  │◄── Notif: Ready ───────┤
  │                        │
  ├─ Ambil buku ───────────┤
  │  (admin processes)     │
  │                        │
  ├─ OR ───────────────────┤
  │                        │
  ├─ Expired (1 jam) ──────┤
  │                        ├─ expireOldActiveBookings()
  │                        │  → cascade activate next
  │                        │
  │◄── Notif: Expired ─────┤
  │                        │
  ├─ Cancel Booking ───────┤
  │  POST /booking/cancel  │
  │                        │
  │◄── Booking Cancelled ──┤
  │    → activate next     │
  │                        │
```

### 11.4 Admin CRUD Flow

```
                    ┌──────────────┐
                    │ Admin Login   │
                    └──────┬───────┘
                           │
              ┌────────────┴────────────┐
              │                         │
         Manage Books            Manage Authors
         Manage Categories       Manage Publishers
         Manage Loans            Manage Users
         Manage Reviews          Manage Bookings
         Manage Fines            Generate Reports
              │                         │
              ▼                         ▼
    ┌──────────────────┐     ┌──────────────────┐
    │ Index (list)      │     │ Create (form)     │
    │ • Table view      │     │ • Validate input  │
    │ • Search/filter   │     │ • Save to DB      │
    │ • Pagination      │     │ • Flash success   │
    │ • Action buttons  │     │ • Redirect        │
    └────────┬─────────┘     └────────┬─────────┘
             │                        │
    ┌────────▼─────────┐     ┌────────▼─────────┐
    │ Edit (form)       │     │ Delete (confirm)  │
    │ • Load existing   │     │ • Check relations │
    │ • Validate        │     │ • Delete or error │
    │ • Update DB       │     │ • Flash message   │
    │ • Redirect        │     │ • Redirect        │
    └──────────────────┘     └──────────────────┘
```

---

## 12. API / AJAX Mapping

### 12.1 AJAX Endpoints (Client-side fetch/json)

| Endpoint | Method | Purpose | Controller | Rate Limit |
|---|---|---|---|---|
| `/books/fetch` | GET | Fetch books (filtered/paginated) JSON | `BookController@publicFetch` | — |
| `/authors/fetch` | GET | Fetch authors (paginated) JSON | `AuthorController@publicFetch` | — |
| `/categories/fetch` | GET | Fetch categories (paginated) JSON | `CategoryController@publicFetch` | — |
| `/admin/books/search` | GET | Admin book search JSON | `BookController@adminSearch` | 20/min |
| `/admin/api/chart-data` | GET | Dashboard chart data (inline closure) | Inline closure in routes | — |
| `/admin/api/expire-bookings` | GET | Expire old bookings (inline) | Inline closure in routes | — |
| `/user/profile/check-username` | GET | Check username availability | `HomeController@checkUsername` | — |
| `/admin/profile/check-username` | GET | Check admin username availability | `AdminController@checkUsername` | — |

### 12.2 Form Submit Endpoints (Non-AJAX)

| Endpoint | Method | Purpose | Controller | Throttle |
|---|---|---|---|---|
| `/login` | POST | Login | `LoginController@login` | 10/min |
| `/register` | POST | Register | `RegisterController@register` | 10/min |
| `/logout` | POST | Logout | `LoginController@logout` | — |
| `/email/resend` | POST | Resend verification | `VerificationController@resend` | 5/min |
| `/user/books/{book}/request` | POST | Request loan | `LoanController@requestLoan` | 10/min |
| `/user/books/{book}/book` | POST | Create booking | `LoanController@bookLoan` | 10/min |
| `/user/books/{book}/reviews` | POST | Submit review | `ReviewController@store` | 10/min |
| `/user/reviews/{review}` | PUT | Update review | `ReviewController@update` | — |
| `/user/loans/{loan}/bookmark` | PUT | Update bookmark AJAX | `LoanController@updateBookmark` | — |
| `/user/loans/{loan}/extend` | PUT | Extend loan | `LoanController@extendLoan` | — |
| `/user/loans/{loan}/pay-deposit` | POST | Pay deposit | `LoanController@payDeposit` | — |
| `/user/wishlist/add` | POST | Add wishlist | `LoanController@...` | — |
| `/user/phone-verify/send` | POST | Send OTP | `PhoneVerificationController@sendCode` | 5/min |
| `/user/phone-verify/verify` | POST | Verify OTP | `PhoneVerificationController@verify` | — |
| `/user/phone-verify/resend` | POST | Resend OTP | `PhoneVerificationController@resend` | 5/min |
| `/admin/loan-requests/{id}/approve` | POST | Approve loan | `LoanController@approveLoan` | — |
| `/admin/loan-requests/{id}/reject` | POST | Reject loan | `LoanController@rejectLoan` | — |
| `/admin/loans/{loan}/return` | POST | Return book | `LoanController@returnLoan` | — |
| `/admin/loans/{loan}/pay-fine` | POST | Pay fine | `LoanController@payFine` | — |
| `/setup` | POST | Save DB config | `SetupController@saveDatabase` | — |
| `/setup/admin` | POST | Create admin + migrate | `SetupController@admin` | — |
| `/setup/settings` | POST | Save app settings | `SetupController@settings` | — |
| `/setup/test-db` | POST | Test DB connection | `SetupController@testDatabase` | — |

---

## 13. Technical Debt & Recommendations

### 13.1 Critical Issues

| # | Issue | Location | Risk | Recommendation |
|---|---|---|---|---|
| 1 | **Fat Controllers** | Semua controller (terutama `LoanController` 1084 baris) | Tinggi | Pindahkan business logic ke Service layer / Action classes |
| 2 | **N+1 Query Potential** | `admin/dashboard.blade.php` — inline query `\App\Models\Book::where('available_stock', '>', 0)->count()` di view | Medium | Pass dari controller, jangan query di view |
| 3 | **Hardcoded JS di Blade** | Hampir semua file blade memiliki `<script>` inline | Medium | Pisahkan ke file `.js` terpisah, gunakan Vite bundling |
| 4 | **No API Routes** | `routes/api.php` tidak ada | Medium | Jika butuh mobile app atau third-party integration |
| 5 | **CSRF di Setup** | Setup pages menggunakan `fetch()` tanpa CSRF token yang proper | Sedang | Setup route tanpa middleware — perlu perhatian keamanan |

### 13.2 Code Quality Issues

| # | Issue | Location |
|---|---|---|
| 6 | **Duplicate Filter Logic** | Filter buku (search, category, author, etc) di-duplicate di `index()`, `publicFetch()`, `adminSearch()` | `BookController` |
| 7 | **Inline Tailwind Config** | `tailwind.config = {...}` di `<script>` di layout | `layouts/app.blade.php` |
| 8 | **Hardcoded Colors** | Color values di-duplicate di CSS dan Tailwind config | `layouts/app.blade.php` |
| 9 | **CDN Dependencies** | Tailwind, Alpine, Chart.js, pdf.js via CDN | Semua layout |
| 10 | **Massive Blade Files** | `admin/books/index.blade.php` (390 baris JS), `books/index.blade.php` (537 baris) | Frontend |

### 13.3 Missing Features / Gaps

| # | Issue | Impact |
|---|---|---|
| 11 | **No Unit Tests** | Tidak ditemukan file test yang bermakna (hanya skeleton) |
| 12 | **No Form Request Classes** | Validasi dilakukan langsung di controller dengan `$request->validate()` |
| 13 | **No API Resources** | JSON response dibangun manual (array mapping) |
| 14 | **No Queue/Job System** | Notifikasi dikirim synchronous (kecuali email verification via Notification) |
| 15 | **No Caching Strategy** | Tidak ada cache untuk query yang sering diakses |
| 16 | **No Scheduled Tasks** | Booking cleanup tidak berjalan otomatis (tidak ada cron job) |
| 17 | **No Event/Listener** | Tidak menggunakan Laravel Events untuk memisahkan side effects |

### 13.4 Security Recommendations

| # | Issue | Recommendation |
|---|---|---|
| 18 | **Admin Sidebar Badge Queries** | Setiap render sidebar mengeksekusi 3+ query (pendingCount, activeLoansCount, bookingCount) | Cache atau eager load |
| 19 | **XSS via {!! $detail['value'] !!}** | Di `books/show.blade.php`, ada output tanpa escaping untuk field `html` | Pastikan hanya trusted content yang menggunakan `{!! !!}` |
| 20 | **Book Delete Confirmation** | Menggunakan `confirm()` JavaScript native | Ganti dengan modal custom |

### 13.5 Performance Recommendations

| # | Issue | Recommendation |
|---|---|---|
| 21 | **Load All Books/Loans as JSON** | Admin pages load 200 records as JSON in `<script>` tag | Implement server-side pagination + AJAX |
| 22 | **CDN TailwindCSS** | Tailwind via CDN = download ~300KB setiap page load | Build dengan Vite + purgeCSS |
| 23 | **No Eager Loading di View** | Beberapa view memanggil relasi di loop | Perbaiki dengan `with()` di controller |

---

## Appendices

### A. File Structure — All Blade Files (64 files)

```
resources/views/
├── home.blade.php
├── layouts/
│   ├── app.blade.php
│   └── admin.blade.php
├── auth/
│   ├── login.blade.php
│   ├── register.blade.php
│   └── verify.blade.php
├── books/
│   ├── index.blade.php
│   ├── show.blade.php
│   ├── ebook.blade.php
│   └── reader.blade.php
├── authors/
│   └── index.blade.php
├── categories/
│   ├── index.blade.php
│   └── show.blade.php
├── publishers/
│   └── index.blade.php
├── user/
│   ├── dashboard.blade.php
│   ├── loans.blade.php
│   ├── loan-detail.blade.php
│   ├── bookings.blade.php
│   ├── wishlist.blade.php
│   ├── profile.blade.php
│   ├── notifications.blade.php
│   └── phone-verify.blade.php
├── admin/
│   ├── dashboard.blade.php
│   ├── profile.blade.php
│   ├── notifications.blade.php
│   ├── books/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   └── edit.blade.php
│   ├── authors/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   └── edit.blade.php
│   ├── publishers/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   └── edit.blade.php
│   ├── categories/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   └── edit.blade.php
│   ├── loans/
│   │   ├── index.blade.php
│   │   ├── requests.blade.php
│   │   └── fines.blade.php
│   ├── bookings/
│   │   └── index.blade.php
│   ├── users/
│   │   ├── index.blade.php
│   │   └── stats.blade.php
│   ├── reviews/
│   │   └── index.blade.php
│   └── reports/
│       ├── loans.blade.php
│       ├── books.blade.php
│       ├── fines.blade.php
│       └── users.blade.php
├── setup/
│   ├── index.blade.php
│   ├── admin.blade.php
│   ├── settings.blade.php
│   └── complete.blade.php
├── errors/
│   ├── 403.blade.php
│   ├── 404.blade.php
│   └── 500.blade.php
├── components/
│   ├── form-input.blade.php
│   ├── assets/
│   │   ├── fonts.blade.php
│   │   ├── tailwind.blade.php
│   │   ├── alpine.blade.php
│   │   └── chart.blade.php
│   └── inputs/
│       ├── text.blade.php
│       ├── label.blade.php
│       ├── wrapper.blade.php
│       ├── select.blade.php
│       ├── textarea.blade.php
│       └── file.blade.php
└── vendor/pagination/
    └── tailwind.blade.php
```

### B. Model Summary

| Model | Table | Fillable | Relationships | Key Methods |
|---|---|---|---|---|
| User | `users` | 11 | 6 | `isAdmin()`, `sendPhoneVerificationCode()` |
| Book | `books` | 22 | 5 | `isAvailable()`, `hasEbook()`, `requiresDeposit()` |
| Author | `authors` | 3 | 1 | `photoUrl` accessor |
| Category | `categories` | 4 | 1 | — |
| Publisher | `publishers` | 3 | 1 | `logoUrl` accessor |
| BookLoan | `book_loans` | 19 | 2 | `calculateFine()`, `canExtend()`, `extend()` |
| LoanRequest | `loan_requests` | 5 | 2 | — |
| Booking | `bookings` | 5 | 2 | `activateNextInQueue()` (static) |
| Review | `reviews` | 5 | 2 | — |
| Wishlist | `wishlists` | 2 | 2 | — |
| Notification | `notifications` | 7 | 1 | — |

### C. Key Business Constants

| Konstanta | Nilai |
|---|---|
| Min Password Length | 8 |
| Max Login Attempts | 5 |
| Login Lock Duration | 1 menit |
| IP Rate Limit | 20 requests / 10 menit |
| Loan Max Days (low risk) | 5 |
| Loan Max Days (medium risk) | 2 |
| Loan Max Days (high risk) | 1 |
| Extension Days | +3 |
| Extension Cooldown | 7 hari |
| Booking Expiry | 1 jam |
| Ebook Stream Expiry | 2 jam |
| Ebook Auto-Detect Max Size | 5 MB |
| Default Fine Per Day | Rp 1.000 |
| Avatar Max Size | 1 MB |
| Book Cover Max Size | 2 MB |
| Ebook File Max Size | 50 MB |
| reCAPTCHA Min Score | 0.7 |

---

*Dokumen ini dibuat berdasarkan reverse engineering dari source code project LibraFlow. Seluruh informasi diverifikasi dari file yang ada.*
