# ISSUES.md

Temuan hasil audit dokumentasi vs kode aktual (Agustus 2026), kini dilengkapi
status penyelesaian per item. Sesuai aturan di `AGENTS.md` (Rule 13 & 14),
temuan dicatat di sini sebelum diputuskan/diperbaiki.

---

## 🐞 Bug (berpotensi error saat runtime)

### 1. `LoanController::payDeposit()` — variabel `$request` tidak terdefinisi ✅ SUDAH DIPERBAIKI

**File:** `app/Modules/Loan/Controllers/LoanController.php:1143-1225`

Method signature-nya `payDeposit(BookLoan $loan)` — **tidak menerima
parameter `$request`**. Tapi di body method (baris 1198, 1217) ada
pemanggilan `$request->expectsJson()` dan `$request->header(...)`.

**Dampak:** Setiap kali endpoint `POST /loans/{loan}/pay-deposit` dipanggil,
baris ini akan memicu error `Undefined variable $request` (fatal error di
PHP 8.3, karena strict). Fitur bayar deposit via wallet kemungkinan besar
**tidak berfungsi sama sekali** di kondisi saat ini, kecuali ada global
helper `$request` yang ter-inject entah bagaimana (tidak ditemukan bukti
untuk itu di codebase).

**Saran:** Tambahkan `Illuminate\Http\Request $request` ke signature method.

**Status (Agustus 2026):** ✅ Sudah diperbaiki. Signature aktual di
`LoanController.php` sekarang `payDeposit(Illuminate\Http\Request $request, BookLoan $loan)`.

---

## 🗑️ Dead code / file tidak terpakai

### 2. `app/Models/BookLoan.php` — model duplikat yang tidak dipakai ✅ SUDAH DIHAPUS

**File:** `app/Models/BookLoan.php`

Project ini sudah migrasi ke struktur modular (`app/Modules/Loan/Models/BookLoan.php`
adalah model yang aktif dipakai di seluruh controller & routes). Tapi ada
model lama `App\Models\BookLoan` yang masih tersisa di `app/Models/`.

Model lama ini juga referensi ke class yang **tidak ada**:
`\App\Models\Booking::class` — padahal `Booking` sekarang ada di
`App\Modules\Loan\Models\Booking`, bukan di `App\Models`.

**Dampak:** Tidak ada dampak fungsional langsung (tidak ada kode aktif yang
`use App\Models\BookLoan`), tapi berpotensi membingungkan developer/AI
agent berikutnya yang mengira ini model yang benar — dan kalau ada yang
tidak sengaja pakai class ini, method seperti `canExtend()` akan
error karena manggil class yang tidak ada.

**Saran:** Hapus file ini kalau memang sudah tidak dipakai (konfirmasi dulu
tidak ada referensi tersembunyi, misal lewat `composer dump-autoload -o`
lalu cek classmap).

**Status (Agustus 2026):** ✅ Sudah dihapus. Audit referensi `App\Models\BookLoan`
menunjukkan nol pemakaian di app/routes/tests/database/config. File dihapus,
`composer dump-autoload -o` dijalankan ulang (10230 class), dan aplikasi boot
normal (`route:list` 182 route tanpa error).

### 3. `database/factories/SETUP.md` — dokumentasi setup lama, path sudah tidak valid ✅ SUDAH DIPERBAIKI

**File:** `database/factories/SETUP.md`

Menyebutkan daftar model di namespace `App\Models\*` (User, Book, Author,
Publisher, Category, BookLoan, LoanRequest, Booking, Review, Wishlist,
Notification) sebagai lokasi yang perlu ditambahkan trait `HasFactory`.
Tapi semua model ini (kecuali `User` yang juga dobel — lihat App\Modules\User\Models\User.php)
sekarang berada di `App\Modules\{Catalog,Loan,Review,User}\Models\*`.

**Dampak:** Dokumentasi menyesatkan kalau ada yang mengikuti panduan ini
secara harfiah — akan mengedit/membuat file di path yang salah.

**Saran:** Update path di dokumen ini, atau hapus kalau proses setup factory
ini sudah usang.

**Status (Agustus 2026):** ✅ Ditulis ulang sebagai referensi pemetaan
factory ↔ model dengan path modular yang benar. Audit menunjukkan semua
model yang punya factory sudah memakai trait `HasFactory` (hanya
`Withdrawal` dan `LoanQrVerification` yang belum punya factory), jadi
panduan lamanya memang sudah selesai misinya.

### 4. `composer.json` — autoload PSR-4 untuk namespace `V2\` menunjuk ke folder yang tidak ada ✅ SUDAH DIPERBAIKI

**File:** `composer.json`

```json
"psr-4": {
    "App\\": "app/",
    "App\\Modules\\": "app/Modules/",
    "V2\\": "v2/",
    ...
}
```

Folder `v2/` **tidak ada** di project ini.

**Dampak:** Tidak error langsung (Composer hanya skip kalau folder kosong/tidak
ada), tapi ini entry mati yang membingungkan — kemungkinan sisa dari
eksperimen/refactor yang belum dibersihkan.

**Saran:** Hapus entry ini dari `composer.json` kalau memang tidak dipakai,
lalu jalankan `composer dump-autoload`.

**Status (Agustus 2026):** ✅ Entry `V2\` dihapus dari autoload PSR-4.
Lock di-refresh (`composer update --lock`), `composer validate` bersih
tanpa warning, aplikasi boot normal (182 route).

---

## 📄 Dokumentasi vs kode tidak sinkron

### 5. Klaim "ambil buku dalam 24 jam" tidak ada enforcement di kode ✅ DITUTUP

**Ditemukan di:** `DOKUMENTASI.md` (versi lama sebelum diperbarui)

Dokumentasi lama menyebutkan aturan "Approved → ambil buku dalam 24 jam"
sebagai bagian dari alur peminjaman. Tapi di
`LoanController::approveLoan()` dan seluruh module Loan, **tidak ditemukan
logic** yang men-track deadline 24 jam atau otomatis membatalkan loan yang
tidak diambil dalam waktu tsb (berbeda dengan Booking yang memang punya
`expireOldActiveBookings()` untuk kasus antrian 1 jam).

**Dampak:** Kalau ini memang requirement bisnis yang diinginkan, fitur ini
**belum diimplementasikan**. Kalau bukan requirement aktif, dokumentasi lama
menyesatkan. Sudah diperbaiki di `DOKUMENTASI.md` versi baru (klaim ini
dihapus) — tapi keputusan bisnis (apakah perlu diimplementasikan) tetap
perlu diambil oleh tim.

**Status (Agustus 2026):** ✅ Ditutup. Sisi dokumentasi sudah beres (klaim
dihapus dari `DOKUMENTASI.md` versi baru — docs kini akurat terhadap kode).
Implementasi fitur "ambil buku dalam 24 jam" tidak dikerjakan; kalau suatu
saat dibutuhkan, buka sebagai feature request baru dengan keputusan bisnis.

### 6. Klaim "Admin verifikasi kode deposit" tidak sesuai alur kode aktual ✅ DITUTUP

**Ditemukan di:** `DOKUMENTASI.md` (versi lama)

Dokumentasi lama menyebutkan: "User wajib upload bukti transfer" dan "Admin
verifikasi kode deposit" untuk deposit buku Langka. Kode aktual
(`LoanController::payDeposit()`) menunjukkan deposit dibayar **otomatis
dari saldo Wallet** (lock balance) — tidak ada upload bukti transfer maupun
proses verifikasi kode oleh admin sama sekali.

**Dampak:** Dokumentasi lama menggambarkan alur yang sudah tidak ada
(kemungkinan sisa dari versi awal sebelum modul Wallet/Payment dibuat).
Sudah dikoreksi di `DOKUMENTASI.md` versi baru.

**Status (Agustus 2026):** ✅ Ditutup — docs sudah dikoreksi di versi baru,
tidak ada sisa ketidaksesuaian yang perlu dikerjakan.

### 7. `config/loan.php` — komentar menyebut ability `'scanner:*'`, kode aktual pakai `'admin'` ✅ SUDAH DIPERBAIKI

**File:** `config/loan.php` (komentar) vs `app/Http/Middleware/EnsureScannerApi.php`

Komentar di `config/loan.php` bilang scanner QR pakai "ability literal
`'scanner:*'`". Tapi middleware `EnsureScannerApi` yang benar-benar
menjalankan pengecekan memakai ability literal `'admin'` (dikonfirmasi juga
oleh `docs/scanner-api.md` yang sudah akurat).

**Dampak:** Kecil (cuma komentar, bukan kode yang dieksekusi), tapi
berpotensi menyesatkan siapapun yang baca config file ini duluan sebelum
baca middleware-nya langsung.

**Saran:** Update komentar di `config/loan.php` agar konsisten dengan
`EnsureScannerApi` dan `docs/scanner-api.md`.

**Status (Agustus 2026):** ✅ Komentar dikoreksi menjadi ability literal
`'admin'`, konsisten dengan `EnsureScannerApi` dan `docs/scanner-api.md`.
Sintaks tervalidasi `php -l` tanpa error.

### 8. Command `oauth:security-report` tidak terdokumentasi di manapun ✅ SUDAH DIDOKUMENTASIKAN

**File:** `app/Console/Commands/OAuthSecurityReportCommand.php`

Command ini ada dan berfungsi (laporan insiden reuse token OAuth), tapi
sebelumnya tidak disebut di `DOKUMENTASI.md`, `docs/auth_api.md`, maupun
`docs/mobile_api.md`. Sudah ditambahkan referensinya di `DOKUMENTASI.md`
versi baru (bagian "Mobile App"), tapi belum ada dokumentasi detail
(opsi/flag, cara baca output, kapan sebaiknya dijalankan).

**Saran:** Tambahkan bagian singkat di `docs/auth_api.md` atau
`docs/mobile_api.md` tentang command ini kalau memang dipakai rutin
(misal via cron/monitoring).

**Status (Agustus 2026):** ✅ Section "Command Maintenance:
`oauth:security-report`" ditambahkan di `docs/auth_api.md` — mencakup isi
laporan + sumber datanya, kapan sebaiknya dijalankan, dan tindak lanjut
kalau ada reuse incident.

---

## ✅ Temuan audit lanjutan yang langsung diperbaiki (Agustus 2026)

Temuan berikut muncul saat audit dokumentasi vs kode tahap kedua dan sudah
diperbaiki dalam sesi yang sama:

### 9. Email akun default di README/DOKUMENTASI tidak cocok dengan seeder

Dokumentasi lama menuliskan `admin@librasix.test` / `user@librasix.test`,
padahal `database/seeders/UserSeeder.php` membuat `admin@library.com` /
`user@library.com` (konsisten dengan test suite). Sudah dikoreksi di
`README.md` dan `DOKUMENTASI.md`.

### 10. `composer.json` tidak sinkron dengan `composer.lock` / kode

- `laravel/framework` tertulis `^12.0`, padahal ter-install v13.5.0 → dikoreksi ke `^13.0`.
- `spatie/laravel-medialibrary`, `spatie/laravel-permission`,
  `invoiceninja/eternasuitcase` tercantum di require tapi tidak ada di lock,
  vendor, maupun dipakai kode → dihapus dari require.
- `barryvdh/laravel-dompdf`, `midtrans/midtrans-php`, `twilio/sdk` dipakai
  intensif oleh kode (`\Midtrans\*`, `Twilio\Rest\Client`, PDF laporan) dan
  ada di lock, tapi tidak tercantum di require → ditambahkan.
- Constraint `php` diselaraskan ke `^8.3` sesuai dokumentasi Tech Info.
- `laravel/tinker` `^2.10` → `^3.0`, `phpunit/phpunit` `^11.0` → `^12.0`,
  `laravel/sail` dihapus dari require-dev (semua mengikuti versi aktual lock).
- Autoload PSR-4 `V2\` dihapus (rincian di item #4).

---

## Ringkasan Prioritas

| # | Item | Tingkat |
|---|------|---------|
| 1 | `payDeposit()` — `$request` undefined | ✅ Selesai — sudah diperbaiki di kode |
| 2 | `App\Models\BookLoan` dead code | ✅ Selesai — file dihapus, autoload & boot terverifikasi |
| 3 | `SETUP.md` path model usang | ✅ Selesai — ditulis ulang sebagai pemetaan factory↔model |
| 4 | `V2\` autoload menunjuk folder tak ada | ✅ Selesai — entry dihapus, validate bersih |
| 5 | Klaim 24 jam ambil buku (sudah dikoreksi di docs) | ✅ Ditutup — docs akurat; fitur menunggu keputusan bisnis |
| 6 | Klaim verifikasi kode deposit (sudah dikoreksi di docs) | ✅ Ditutup — sudah dikoreksi |
| 7 | Komentar `scanner:*` vs `admin` di config | ✅ Selesai — komentar dikoreksi |
| 8 | `oauth:security-report` belum terdokumentasi detail | ✅ Selesai — didokumentasikan di `docs/auth_api.md` |
| 9 | Email akun default docs vs seeder | ✅ Selesai — docs dikoreksi ke `@library.com` |
| 10 | composer.json ↔ lock out-of-sync | ✅ Selesai — require disinkronkan |

---

*Diperbarui Agustus 2026: seluruh item (#1–#10) sudah diperbaiki atau
ditutup. Satu-satunya yang tersisa sebagai opsi terbuka adalah implementasi
fitur "ambil buku dalam 24 jam" (item #5) — menunggu keputusan bisnis.*
