# LibraFlow Modular Monolith (V2 Strangler Fig)

- **Date:** 2026-06-16
- **Status:** Draft
- **Project:** LibraFlow — Sistem Perpustakaan Digital
- **Stack:** Laravel 13 + PHP 8.3 | MySQL | TailwindCSS + Alpine.js

---

## 1. Problem Statement

LibraFlow saat ini menggunakan **flat Laravel structure** — semua Models, Controllers, Services, Routes, dan Migrations tercampur dalam satu folder tanpa pemisahan domain. Akibatnya:

- `LoanController` gemuk — menangani 3-4 domain berbeda (loan, booking, wishlist, fine)
- Dependency antar fitur tidak jelas — semua model bisa akses semua model
- Semakin besar project, semakin sulit di-maintain
- Tidak ada batasan / contract antar domain

## 2. Constraints

- **V1 tidak boleh disentuh** — semua file `app/` tetap utuh
- **Logika bisnis identik** — bukan rewrite, hanya restruktur folder + namespace
- **Satu Laravel instance** — V1 dan V2 jalan bareng di project yang sama
- **Database MySQL sama** — V1 dan V2 pake tabel `perpustakaanv2` yang sama
- **User tidak merasakan perubahan** — URL, response, behavior harus tetap

## 3. Approach

**Strangler Fig Pattern + Modular Monolith**

V2 dibangun di folder `v2/` terpisah dari `app/`. V1 tetap berjalan normal. Setiap module di V2 selesai, route V1 diarahkan ke V2. V1 dimatikan saat V2 sudah lengkap.

**Arsitektur V2:** Modular Monolith — setiap domain bisnis menjadi module independen yang hanya berkomunikasi via interface/event.

## 4. Module Boundaries

| Module | Models | Controllers | Dependensi ke modul lain |
|---|---|---|---|
| **Catalog** | Book, Author, Publisher, Category | BookController, AuthorController, PublisherController, CategoryController | None |
| **Loan** | BookLoan, LoanRequest, Booking, Wishlist | LoanController | → Catalog (interface: stock check) → User (interface: get user) → Payment (event: fine) |
| **Payment** | Wallet, WalletTransaction, Withdrawal | WalletController, PaymentController | → User (interface: get user) |
| **User** | User, Notification | Auth Controllers, AdminController, PhoneVerificationController | None |
| **Review** | Review | ReviewController | → Catalog (interface: book exists) → User (interface: user exists) |

## 5. Data Flow Antar Module

```
Catalog ──interface──► Loan ──interface──► User
   │                      │
   └──interface──► Review │
                           └──event──► Payment
```

Aturan ketat:
- **Interface** didefinisikan di `v2/Shared/Contracts/`
- **Event** untuk komunikasi asynchronous (contoh: OrderPlaced → ReserveStock)
- **Larangan keras:** import model/module lain secara langsung

## 6. Struktur Folder V2

```
v2/
├── Modules/
│   ├── Catalog/
│   │   ├── Controllers/
│   │   │   └── BookController.php
│   │   │   └── AuthorController.php
│   │   │   └── PublisherController.php
│   │   │   └── CategoryController.php
│   │   ├── Models/
│   │   │   └── Book.php
│   │   │   └── Author.php
│   │   │   └── Publisher.php
│   │   │   └── Category.php
│   │   ├── Services/
│   │   ├── Requests/
│   │   ├── Routes/
│   │   │   └── web.php
│   │   ├── Providers/
│   │   │   └── CatalogServiceProvider.php
│   │   └── Database/
│   │       └── Migrations/
│   │
│   ├── Loan/
│   │   ├── Controllers/
│   │   │   └── LoanController.php
│   │   ├── Models/
│   │   │   └── BookLoan.php
│   │   │   └── LoanRequest.php
│   │   │   └── Booking.php
│   │   │   └── Wishlist.php
│   │   ├── Services/
│   │   ├── Requests/
│   │   ├── Routes/
│   │   │   └── web.php
│   │   ├── Providers/
│   │   │   └── LoanServiceProvider.php
│   │   └── Database/
│   │       └── Migrations/
│   │
│   ├── Payment/
│   │   ├── Controllers/
│   │   │   └── WalletController.php
│   │   │   └── PaymentController.php
│   │   ├── Models/
│   │   │   └── Wallet.php
│   │   │   └── WalletTransaction.php
│   │   │   └── Withdrawal.php
│   │   ├── Services/
│   │   ├── Requests/
│   │   ├── Routes/
│   │   │   └── web.php
│   │   │   └── api.php
│   │   ├── Providers/
│   │   │   └── PaymentServiceProvider.php
│   │   └── Database/
│   │       └── Migrations/
│   │
│   ├── User/
│   │   ├── Controllers/
│   │   │   └── Auth/ (LoginController, RegisterController, VerificationController)
│   │   │   └── AdminController.php
│   │   │   └── PhoneVerificationController.php
│   │   │   └── HomeController.php
│   │   ├── Models/
│   │   │   └── User.php
│   │   │   └── Notification.php
│   │   ├── Services/
│   │   ├── Requests/
│   │   ├── Routes/
│   │   │   └── web.php
│   │   ├── Providers/
│   │   │   └── UserServiceProvider.php
│   │   └── Database/
│   │       └── Migrations/
│   │
│   └── Review/
│       ├── Controllers/
│       │   └── ReviewController.php
│       ├── Models/
│       │   └── Review.php
│       ├── Services/
│       ├── Requests/
│       ├── Routes/
│       │   └── web.php
│       ├── Providers/
│       │   └── ReviewServiceProvider.php
│       └── Database/
│           └── Migrations/
│
├── Shared/
│   ├── Contracts/
│   │   └── (interface untuk komunikasi antar module)
│   └── Services/
│       └── BadWordService.php
│       └── SmsService.php
│
├── V2ServiceProvider.php    ← auto-discovery semua module
└── helpers.php              ← global helper functions (jika ada)
```

## 7. Strategi Per-Phase

### Phase 1 — Setup Foundation
- Buat folder `v2/` + struktur
- Tambah autoload `"V2\\": "v2/"` di composer.json
- Buat `V2ServiceProvider.php` (auto-discovery routes)
- Register provider di `bootstrap/providers.php`
- Buat route `/v2/health` untuk verifikasi setup

### Phase 2 — Catalog Module (independen, paling aman)
- Copy Model: Book, Author, Publisher, Category (ubah namespace `App\` → `V2\Modules\Catalog\`)
- Copy Controller: BookController, AuthorController, PublisherController, CategoryController
- Copy Requests, Services (jika ada spesifik)
- Copy routes (dari routes/web.php → v2/Modules/Catalog/Routes/web.php)
- Copy views (dari resources/views/books/ → resources/views/v2/catalog/books/)
- Verifikasi: akses `/v2/books` hasilnya sama dengan `/books`

### Phase 3 — User Module
- Copy Model: User, Notification
- Copy Controller: Auth/*, AdminController, HomeController, PhoneVerificationController
- Copy routes, views
- Verifikasi: login, register, profile, admin dashboard

### Phase 4 — Loan Module (paling kompleks)
- Copy Model: BookLoan, LoanRequest, Booking, Wishlist
- Copy Controller: LoanController
- Buat interface `CatalogContract` (get book, check stock)
- Buat interface `UserContract` (get user, get role)
- Copy routes, views
- Verifikasi: booking, pinjam, return, fine

### Phase 5 — Payment Module
- Copy Model: Wallet, WalletTransaction, Withdrawal
- Copy Controller: WalletController, PaymentController, WithdrawalController
- Buat interface `UserContract` jika belum ada
- Copy routes, views
- Verifikasi: topup, bayar, withdraw

### Phase 6 — Review Module
- Copy Model: Review
- Copy Controller: ReviewController
- Copy routes, views
- Verifikasi: CRUD review

### Phase 7 — Cutover
- Ganti route V1 → arahkan ke V2 controller
- Hapus prefix `/v2/` (route langsung di root)
- Tes semua flow end-to-end
- Hapus file V1 yang sudah tidak dipakai (optional)

## 8. Yang Tetap Sama

- **Logika bisnis** — method, perhitungan, validasi, query tidak berubah
- **Database** — tabel `perpustakaanv2` tetap, migrations tetap
- **View Blade** — template tetap, hanya path disesuaikan
- **URL structure** — user tidak merasakan perubahan
- **Package dependencies** — tidak ada package baru

## 9. Yang Berubah

- **Namespace** — `App\` → `V2\`
- **Folder** — flat (layer-based) → per module (domain-based)
- **Komunikasi** — langsung akses model → via interface/event
- **Autoload** — tambah `"V2\\": "v2/"` di composer.json
- **Routing** — satu file `routes/web.php` → per-module di `v2/Modules/{Mod}/Routes/web.php`

## 10. Aturan Komunikasi Antar Module

```php
// ✅ BOLEH: via interface
app(StockCheckerInterface::class)->isAvailable($sku, $qty);

// ✅ BOLEH: via event
event(new OrderPlaced($order));

// ❌ TIDAK BOLEH: akses model module lain langsung
\V2\Modules\Inventory\Models\Product::where('sku', $sku)->first();
```

## 11. Testing Strategy

- Setiap module punya test sendiri di `tests/v2/Modules/{Module}/`
- Test unit pake mock interface untuk module tetangga
- Test integration cross-module di `tests/v2/Feature/`
- Test V1 tetap jalan — tidak ada perubahan

## 12. Resiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Lupa update import namespace | Pastikan `composer dump-autoload` setelah phase |
| Route conflict V1 vs V2 | V2 pake prefix `/v2/` sampai cutover |
| View path error | Daftarkan `resources/views/v2/` di ViewServiceProvider |
| Session/Auth tidak jalan di V2 | V2 pake guard & auth yang sama dengan V1 (Laravel native) |
| Coupling tersembunyi | Review tiap file sebelum dipindah — pastikan tidak ada import lintas module |
