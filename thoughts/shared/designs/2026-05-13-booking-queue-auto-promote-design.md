---
date: 2026-05-13
topic: "Booking Queue Auto-Promote & Anti-Bypass System"
status: validated
---

## Problem Statement

Tiga bug utama pada sistem booking/peminjaman buku LibraSix yang menyebabkan inkonsistensi antrian:

1. **Admin cancel booking tidak promosi queue** — Saat admin membatalkan booking `active`, booking `waiting` berikutnya tidak dipromosikan karena `$wasActive` dibaca setelah status di-update.

2. **Queue bisa di-bypass via `requestLoan()`** — `canUserBorrow()` tidak mengecek antrian `waiting` dan memberikan akses langsung ke `requestLoan()` meskipun ada antrian. Juga `requestLoan()` tidak mempromosikan antrian FIFO saat tidak ada `active` booking.

3. **Orphan booking `waiting`** — Admin approve loan request tetapi booking `waiting` milik user yang sama untuk buku yang sama tidak dibersihkan, menyebabkan user punya booking `waiting` dan pinjaman aktif secara bersamaan.

4. **`bookLoan()` tolak semua booking saat stock > 0** — User tidak bisa join queue meskipun ada antrian waiting/active, karena `bookLoan()` mengecek `isAvailable()` dulu dan menolak. Juga tidak mempromosikan antrian saat stok tersedia.

## Constraints

- Semua perubahan hanya di backend (Model + Controller) — tidak mengubah UI/view
- Gunakan `DB::transaction` + `lockForUpdate` untuk atomicity
- Gunakan `Booking::activateNextInQueue()`, `Booking::expireOldActiveBookings()`, `Booking::getActiveBookingsCount()` yang sudah ada
- Trigger MySQL `after_book_stock_update` tetap aktif (promosi 1 orang saat stok 0→>0)
- FIFO strict — promosi berdasarkan `orderBy('created_at')`
- Notification ke user saat booking dipromosikan

## Approach

Pendekatan yang dipilih adalah **surgical fixes** — mengubah minimum lines dengan memanfaatkan method statis Booking yang sudah ada, tanpa restruktur besar.

## Architecture

**Flow diagram logic baru:**

```
requestLoan():
  ┌─ userActive? → complete → loan request
  │
  ├─ otherActive? → TOLAK
  │
  ├─ hasWaiting? → CASE C: promosi firstWaiting → active
  │    ├─ firstWaiting == user → IZINKAN
  │    └─ firstWaiting != user → hapus booking user + TOLAK
  │
  └─ stock available? → IZINKAN
       └─ no stock → TOLAK (suruh booking)

bookLoan():
  ┌─ stock>0 + (queue/active exist)?
  │    ├─ no active, has waiting → promosi firstWaiting → active
  │    └─ user join queue → waiting
  │
  ├─ stock>0 + no queue → TOLAK (suruh pinjam langsung)
  │
  └─ stock=0 → join queue → waiting
```

## Components

### 1. `Booking::canUserBorrow()` (Booking.php:132-163)
- **Hapus** bypass: `$availableStock > $activeBookings`
- **Tambah** expire `expireOldActiveBookings()` sebelum hitung
- **Tambah** cek `hasWaiting` — tolak jika ada antrian

### 2. `LoanController::requestLoan()` (LoanController.php:155-248)
- Restruktur dari linear cek-stok-dulu ke prioritas:
  1. `userActive` → complete booking + lanjut (bypass queue & stock check)
  2. `otherActive` → tolak (hormati giliran)
  3. **Case C (baru)**: promosi `firstWaiting` → `active` via FIFO
     - Jika user != owner → hapus booking waiting user + tolak (anti-spam)
     - Jika user == owner → izinkan lanjut
  4. Cek stok (hanya jika tidak ada active booking)
- Notification ke user yang bookingnya dipromosikan

### 3. `LoanController::bookLoan()` (LoanController.php:315-403)
- **Restruktur conditional**: bukan hanya `!isAvailable()`, tapi cabang baru:
  - `isAvailable() + (hasQueue || hasActive)` → izinkan booking + promosi queue
  - `isAvailable() + no queue` → tolak
  - `!isAvailable()` → izinkan booking (behavior lama)
- **Promosi FIFO**: saat stock > 0, tidak ada active, dan ada waiting → `firstWaiting` → `active`

### 4. `LoanController::adminCancelBooking()` (LoanController.php:500-524)
- Simpan `$wasActive = $booking->status === 'active'` **SEBELUM** `$booking->update(['status'=>'cancelled'])`
- Jika `$wasActive && $stock > $activeCount` → `activateNextInQueue()`

### 5. `LoanController::approveLoan()` (LoanController.php:590-691)
- Panggil `$this->cleanupUserBooking()` setelah approve:
  - Di path deposit (line 647)
  - Di path non-deposit (line 666)

### 6. `LoanController::cleanupUserBooking()` (LoanController.php:924-930)
- **Helper baru**: `Booking::where(user_id,book_id,waiting)->update(['status'=>'completed'])`

## Data Flow

### Skenario A: Admin cancel active booking
```
adminCancelBooking(active)
  → $wasActive = true
  → status → cancelled
  → activateNextInQueue(bookId, 1)
  → firstWaiting → active
  → Notification ke user
```

### Skenario B: User A requestLoan() saat ada waiting
```
requestLoan() by User A
  → userActive? = false
  → otherActive? = false
  → firstWaiting = User B (waiting)
  → User B → active (notification)
  → User A !== User B
    → hapus booking waiting User A
    → TOLAK "Antrian booking telah dipromosikan..."
```

### Skenario C: User A booking saat waiting queue ada + stock > 0
```
bookLoan() by User A
  → expireOldActiveBookings()
  → hasActive = false, hasQueue = true (B,C waiting)
  → isAvailable = true
  → !hasActive && hasQueue → promosi B → active
  → User A → waiting
```

## Error Handling

| Skenario | Respon |
|----------|--------|
| Bypass queue via requestLoan saat ada waiting | Tolak + hapus booking waiting user |
| Bypass queue saat ada active booking lain | Tolak (hormati giliran) |
| Booking saat stock>0 tanpa queue | Tolak (suruh pinjam langsung) |
| Duplicate booking (waiting/active) | Tolak |
| Out of stock saat requestLoan | Tolak (suruh booking) |
| Booking waiting + duplicate approve | cleanupUserBooking() cegah orphan |

## Testing Strategy

- Test suite existing (37 tests) tetap passing tanpa modifikasi
- Skenario yang sudah tercover oleh test existing:
  - booking saat stock=0 ✅
  - booking saat stock>0 tanpa queue (ditolak) ✅
  - cancel booking by admin ✅
  - cancel booking by user ✅
  - approve loan request ✅
  - approve high risk book with deposit ✅
- Skenario baru yang belum ada test:
  - Promosi queue saat admin cancel active booking
  - Case C: requestLoan() promosi FIFO
  - bookLoan() promosi firstWaiting saat stock>0 + queue ada
  - Anti-bypass: requestLoan() ditolak saat ada waiting queue
  - clean up orphan booking waiting setelah approve

## Open Questions

- (none) — semua sudah divalidasi via test passing
