# Booking Queue Auto-Promote & Anti-Bypass System

**Goal:** Memperbaiki 4 bug inkonsistensi antrian booking dan memastikan FIFO queue dipromosikan dengan benar di semua skenario.

**Design:** `thoughts/shared/designs/2026-05-13-booking-queue-auto-promote-design.md`

---

## Ringkasan

Empat bug utama diperbaiki dengan pendekatan **surgical fixes** — mengubah minimum baris dengan memanfaatkan method statis `Booking` yang sudah ada:

1. **`adminCancelBooking()` / `cancelBooking()` baca `$wasActive` setelah update** — Saat admin/user membatalkan booking `active`, status sudah berubah jadi `cancelled` sebelum dicek, promosi queue tidak pernah terjadi. Diperbaiki dengan menyimpan status **sebelum** update.

2. **Queue bisa di-bypass via `requestLoan()`** — Method `canUserBorrow()` sebelumnya mengizinkan bypass jika `$availableStock > $activeBookings`, mengabaikan antrian `waiting`. Diperbaiki dengan restruktur total `requestLoan()` menjadi logika prioritas 4-level, plus `canUserBorrow()` sekarang menolak jika ada `waiting`.

3. **Orphan booking `waiting` setelah approve loan** — Admin approve loan request tetapi booking `waiting` milik user yang sama untuk buku yang sama tidak dibersihkan. Ditambah `cleanupUserBooking()` dipanggil di kedua path approve (deposit dan non-deposit).

4. **`bookLoan()` tolak semua booking saat stock > 0** — Sebelumnya `bookLoan()` hanya mengecek `!isAvailable()` dan menolak jika stok tersedia. Sekarang: jika stok > 0 + ada queue, promosi FIFO + izinkan booking. Jika stok > 0 + tidak ada queue, tolak dengan pesan suruh pinjam langsung.

---

## File yang Diubah

| File | Method | Jenis Perubahan |
|------|--------|----------------|
| `app/Models/Booking.php` | `canUserBorrow()` | Modifikasi logika |
| `app/Http/Controllers/LoanController.php` | `requestLoan()` | Restruktur total |
| `app/Http/Controllers/LoanController.php` | `bookLoan()` | Restruktur conditional |
| `app/Http/Controllers/LoanController.php` | `adminCancelBooking()` | Fix timing `$wasActive` |
| `app/Http/Controllers/LoanController.php` | `cancelBooking()` | Fix timing `$wasActive` |
| `app/Http/Controllers/LoanController.php` | `approveLoan()` | Tambah call `cleanupUserBooking()` |
| `app/Http/Controllers/LoanController.php` | `cleanupUserBooking()` | **Method baru** |

---

## Perubahan Detail

### 1. `Booking::canUserBorrow()` — Hapus Bypass Queue + Anti-Bypass

**Lokasi:** `app/Models/Booking.php:132-163`

**Baris sebelum (old):**
```php
$availableStock = $book->available_stock;
$activeBookings = self::getActiveBookingsCount($bookId);

if (self::hasActiveBooking($userId, $bookId)) {
    return true;
}

if ($activeBookings > 0) {
    // ⚠ BYPASS: kalau stok > active booking, izinkan pinjam langsung
    // padahal ada antrian waiting yang harusnya didahulukan
    if ($availableStock > $activeBookings) {
        return true;
    }
    return false;
}

return $availableStock > 0;
```

**Baris sesudah (new):**
```php
$availableStock = $book->available_stock;

if (self::hasActiveBooking($userId, $bookId)) {
    return true;
}

// ✅ Bersihkan expired agar perhitungan akurat
self::expireOldActiveBookings();

$activeBookings = self::getActiveBookingsCount($bookId);

if ($activeBookings > 0) {
    return false;  // ✅ Hapus bypass. Ada active = tolak
}

// ✅ CEK BARU: Ada antrian waiting? → tolak (promosi dilakukan di requestLoan)
$hasWaiting = self::where('book_id', $bookId)
    ->where('status', 'waiting')
    ->exists();

if ($hasWaiting) {
    return false;
}

return $availableStock > 0;
```

| Aspek | Sebelum | Sesudah |
|-------|---------|---------|
| `$availableStock > $activeBookings` | Return `true` (bypass queue) | Dihapus |
| `expireOldActiveBookings()` | Tidak dipanggil | Dipanggil sebelum hitung |
| Cek `hasWaiting` | Tidak ada | Ada — tolak jika ada antrian |

---

### 2. `LoanController::requestLoan()` — Restruktur ke Prioritas 4-Level

**Lokasi:** `app/Http/Controllers/LoanController.php:155-248`

**Perubahan:** Dari pola linear (cek `canUserBorrow()` → cek stok → buat loan request) menjadi **4-level priority logic** di dalam `DB::transaction` + `lockForUpdate`:

```
requestLoan():
  1. userActive? → complete booking → lanjut ke loan request
  2. otherActive? → TOLAK
  3. hasWaiting?  → CASE C: promosi firstWaiting → active via FIFO
       ├─ firstWaiting == user → IZINKAN lanjut
       └─ firstWaiting != user → hapus booking user + TOLAK
  4. stock habis? → TOLAK
```

**Logika sebelum (line 160-182 old):**
- Panggil `Booking::canUserBorrow()` sebagai gate — return boolean
- Jika `false`, cek `$activeBookings` untuk pesan error
- Cek `$existingRequest` duplicate
- Cek `hasActiveBooking` — jika ada, complete booking
- Buat `LoanRequest` — **tidak ada transaction, tidak ada lock**

**Logika sesudah (line 163-248 new):**
- `DB::transaction` + `Book::lockForUpdate()` → atomicity
- `Booking::expireOldActiveBookings()` → bersihkan expired
- Prioritas 4-level (lihat diagram)
- Case C promosi FIFO: `firstWaiting->update(['status'=>'active'])` + `Notification`
- Anti-spam: jika user bukan owner firstWaiting → hapus booking waiting user + tolak
- Notifikasi dikirim ke user yang dipromosikan
- Cek duplicate + create LoanRequest di dalam transaction

**Skenario yang ditangani:**

| Skenario | Perilaku |
|----------|----------|
| User A punya booking active untuk buku ini | Complete booking → lanjut loan request |
| User lain punya booking active | Tolak: "Buku ini sedang diprioritaskan..." |
| Ada antrian waiting, firstWaiting = User A (pengguna) | Promosi User A → active → izinkan loan |
| Ada antrian waiting, firstWaiting = User B | Promosi User B → active → hapus booking user A → tolak |
| Stok habis, tidak ada booking | Tolak: "Stok buku habis..." |
| User sudah punya pending request untuk buku yang sama | Tolak duplicate |

---

### 3. `LoanController::bookLoan()` — Restruktur Conditional + Promosi Queue

**Lokasi:** `app/Http/Controllers/LoanController.php:261-403`

**Logika sebelum:**
```php
if ($freshBook->isAvailable()) {
    throw new \Exception('Buku tersedia. Silakan langsung mengajukan peminjaman.');
}
// Kalau stok habis, izinkan booking (waiting)
```

**Masalah:** User tidak bisa join queue meskipun ada antrian waiting/active karena selalu ditolak saat stok > 0.

**Logika sesudah (line 326-363 new):**
```php
// Bersihkan expired agar perhitungan akurat
Booking::expireOldActiveBookings();

$hasActive = Booking::where('book_id', $freshBook->id)
    ->where('status', 'active')->exists();

$hasQueue = Booking::where('book_id', $freshBook->id)
    ->where('status', 'waiting')->exists();

if ($freshBook->isAvailable()) {
    if ($hasActive || $hasQueue) {
        // Ada antrian/active → promosikan antrian pertama kalau belum ada active
        if (!$hasActive && $hasQueue) {
            $firstWaiting = Booking::where(..., 'waiting')
                ->orderBy('created_at')->first();
            $firstWaiting->update(['status' => 'active', ...]);
            // Notification ke user
        }
        // User tetap boleh masuk antrian
    } else {
        throw new \Exception('Buku tersedia. Silakan langsung mengajukan peminjaman.');
    }
}
// Kalau stok habis → izinkan booking waiting (behavior lama)
```

| Skenario | Sebelum | Sesudah |
|----------|---------|---------|
| Stock > 0 + ada queue/active | **Tolak** | Promosi FIFO + izinkan booking (waiting) |
| Stock > 0 + tidak ada queue | **Tolak** | **Tolak** (sama, dengan pesan lebih jelas) |
| Stock = 0 | Izinkan booking | Izinkan booking (sama) |

---

### 4. `LoanController::adminCancelBooking()` — Fix Timing `$wasActive`

**Lokasi:** `app/Http/Controllers/LoanController.php:500-524`

**Baris sebelum (old):**
```php
$booking->update(['status' => 'cancelled']);

// ⚠ BUG: $booking->status SUDAH 'cancelled' setelah update
// Kondisi ini SELALU false!
if ($booking->status === 'active') {
    $activeBookings = Booking::getActiveBookingsCount($booking->book_id);
    $stock = $booking->book->available_stock;
    if ($stock > $activeBookings) {
        Booking::activateNextInQueue($booking->book_id, 1);
    }
}
```

**Baris sesudah (new):**
```php
// ✅ Simpan status SEBELUM update
$wasActive = $booking->status === 'active';
$bookId = $booking->book_id;

$booking->update(['status' => 'cancelled']);

// ✅ Pakai $wasActive yang disimpan sebelum update
if ($wasActive) {
    $activeCount = Booking::where('book_id', $bookId)
        ->where('status', 'active')
        ->count();
    $stock = $booking->book->available_stock;
    if ($stock > $activeCount) {
        Booking::activateNextInQueue($bookId, 1);
    }
}
```

**Perubahan kunci:**
1. `$wasActive` dibaca **sebelum** `$booking->update()` — bug fix utama
2. `Booking::getActiveBookingsCount()` diganti dengan `Booking::where('status', 'active')->count()` — karena `getActiveBookingsCount()` juga memanggil `expireOldActiveBookings()` yang tidak diinginkan di sini (expired booking tetap perlu dihitung sebagai slot terpakai dalam konteks ini, lebih akurat pakai count manual)

---

### 5. `LoanController::cancelBooking()` — Fix Timing `$wasActive` (User-Level)

**Lokasi:** `app/Http/Controllers/LoanController.php:417-446`

Perubahan identik dengan `adminCancelBooking()` di atas. Method user-level ini juga mendapatkan fix yang sama:

- `$wasActive` disimpan **sebelum** update status
- Promosi queue hanya jika `$wasActive === true` + stok > activeCount
- Call `activateNextInQueue()` untuk mempromosikan antrian FIFO

Perubahan ini **tidak disebut di design doc** tapi merupakan bug yang sama persis dengan `adminCancelBooking()` — fix diterapkan konsisten di kedua method.

---

### 6. `LoanController::approveLoan()` — Anti-Orphan Booking Waiting

**Lokasi:** `app/Http/Controllers/LoanController.php:590-691`

**Perubahan:** Tambah 2 baris `$this->cleanupUserBooking()` setelah approve:

```php
// Path deposit (line 647):
$this->cleanupUserBooking($loanRequest->user_id, $book->id);

// Path non-deposit (line 666):
$this->cleanupUserBooking($loanRequest->user_id, $book->id);
```

**Mengapa:** Sebelumnya, jika user memiliki booking `waiting` untuk buku yang sama saat admin approve loan, booking tersebut tetap `waiting` (orphan). User jadi punya booking waiting + pinjaman aktif secara bersamaan — inkonsisten.

---

### 7. `LoanController::cleanupUserBooking()` — Helper Baru

**Lokasi:** `app/Http/Controllers/LoanController.php:924-930`

**Kode:**
```php
private function cleanupUserBooking($userId, $bookId)
{
    Booking::where('user_id', $userId)
        ->where('book_id', $bookId)
        ->where('status', 'waiting')
        ->update(['status' => 'completed']);
}
```

Method private ini mengubah semua booking `waiting` milik user untuk buku tertentu menjadi `completed`. Dipanggil dari `approveLoan()` di kedua path (deposit dan non-deposit) untuk mencegah orphan booking.

---

## Dependency Graph Perubahan

```
Booking::canUserBorrow()              ← independen (model)
LoanController::cleanupUserBooking()  ← independen (helper baru)
         ↓
LoanController::requestLoan()         ← uses Booking::canUserBorrow()
LoanController::bookLoan()            ← uses Booking::expireOldActiveBookings()
LoanController::adminCancelBooking()  ← uses Booking::activateNextInQueue()
LoanController::cancelBooking()       ← uses Booking::activateNextInQueue()
         ↓
LoanController::approveLoan()         ← uses cleanupUserBooking()
```

---

## Skenario Testing

### Skenario yang sudah di-cover test existing (passing tanpa modifikasi):
1. Booking saat stock = 0 ✅
2. Booking saat stock > 0 tanpa queue (ditolak) ✅
3. Cancel booking by admin ✅
4. Cancel booking by user ✅
5. Approve loan request ✅
6. Approve high risk book with deposit ✅

### Skenario baru — Manual Test:

#### TC-01: Admin cancel active booking → promosi queue
1. Admin lihat booking list
2. Admin batalkan booking dengan status **active**
3. **Expected:** Booking pertama di antrian (`waiting`) otomatis menjadi `active`
4. User yang dipromosikan mendapat notifikasi "Booking Aktif!"

#### TC-02: requestLoan() saat ada antrian waiting — FIFO promosi
1. User A dan User B booking buku yang sama (waiting queue: A, B)
2. User C (tidak ada booking) panggil requestLoan()
3. **Expected:** User A (firstWaiting) → active, notifikasi ke A
4. User C ditolak: "Antrian booking telah dipromosikan..."

#### TC-03: requestLoan() saat firstWaiting adalah user sendiri
1. User A booking buku X → status waiting
2. User A panggil requestLoan()
3. **Expected:** Booking A dipromosikan → active → loan request dibuat
4. Notifikasi ke User A

#### TC-04: bookLoan() saat stock > 0 + ada queue
1. User A booking (waiting). Stock = 2, tidak ada active.
2. User B panggil bookLoan()
3. **Expected:** User A → active (notifikasi), User B → waiting

#### TC-05: bookLoan() saat stock > 0 + tidak ada queue
1. Buku X, stock = 2, tidak ada booking sama sekali
2. User A panggil bookLoan()
3. **Expected:** Ditolak: "Buku tersedia. Silakan langsung mengajukan peminjaman."

#### TC-06: Approve loan + cleanup booking waiting
1. User A booking buku X → waiting
2. Admin approve loan request User A
3. **Expected:** Booking waiting User A → completed (tidak orphan)
4. User A hanya punya pinjaman aktif, tidak ada booking waiting

#### TC-07: Concurrent cancel booking + queue promo
1. Buku X, stock = 1, ada antrian waiting (User A, User B)
2. Admin cancel satu active booking
3. **Expected:** User A → active, User B tetap waiting

#### TC-08: Duplicate booking + requestLoan anti-spam
1. User A booking buku X → waiting
2. User Booking Y (waiting) panggil requestLoan() untuk buku X
3. **Expected:** Booking waiting Y dihapus, User Y ditolak

### Command untuk testing via artisan tinker:
```bash
# Cek status booking
php artisan tinker
> App\Models\Booking::where('book_id', 1)->pluck('status', 'user_id');

# Simulasi expire
php artisan tinker
> App\Models\Booking::expireOldActiveBookings();

# Cek queue
php artisan tinker
> App\Models\Booking::where('status', 'waiting')->orderBy('created_at')->get();
```

---

## Rollback Plan

Jika perubahan menyebabkan regresi, rollback dapat dilakukan dengan revert git:

```bash
# Cek diff yang akan di-revert
git diff HEAD -- app/Models/Booking.php app/Http/Controllers/LoanController.php

# Revert kedua file
git checkout HEAD -- app/Models/Booking.php app/Http/Controllers/LoanController.php

# Atau revert semua perubahan
git checkout HEAD -- .
```

### File yang di-revert jika perlu rollback terbatas:

| Jika bermasalah | Revert file |
|----------------|-------------|
| `requestLoan()` error | `app/Http/Controllers/LoanController.php` (kembalikan ke old logic) |
| `bookLoan()` salah kondisional | `app/Http/Controllers/LoanController.php` (kembalikan ke old logic) |
| `canUserBorrow()` terlalu ketat | `app/Models/Booking.php` (kembalikan bypass) |
| `adminCancelBooking()` tidak promosi | Kembalikan ke old logic (bug ini yang diperbaiki) |

### Behavior lama yang akan kembali setelah rollback:
- `adminCancelBooking()` tidak mempromosikan queue (bug #1)
- Queue bisa di-bypass via `requestLoan()` (bug #2)
- Orphan booking waiting setelah approve loan (bug #3)
- `bookLoan()` tolak semua booking saat stock > 0 (bug #4)

> **Catatan:** Bug #1 adalah yang paling kritis — saat rollback, admin cancel booking active tidak akan mempromosikan antrian. Pastikan untuk menginformasikan ke admin.
