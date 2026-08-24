---
date: 2026-06-12
topic: "Wallet Transaction Filter"
status: validated
---

## Problem Statement

Halaman wallet user menampilkan **semua transaksi** (topup, deposit_lock, deposit_unlock, fine, withdraw) dalam satu list linear tanpa filter. User tidak bisa memfilter berdasarkan tipe transaksi atau status, sehingga sulit menemukan transaksi spesifik — terutama untuk user dengan riwayat transaksi yang banyak.

## Constraints

- **Stack**: Laravel 13 + Blade + TailwindCSS + vanilla JS — tidak ada Livewire/Vue/React
- **Data sudah di-paginate** (10 transaksi per halaman) — filter client-side tidak akan konsisten跨 halaman
- 5 tipe transaksi: `topup`, `deposit_lock`, `deposit_unlock`, `fine`, `withdraw`
- 4 status: `pending`, `success`, `failed`, `expired`
- Harus mengikuti pattern filter yang **sudah ada** di codebase (Pola A: Form GET)
- Semua label harus via translasi (`lang/*.json`) — konsisten dengan yang sudah ada

## Approach

**Server-side filtering via Form GET** — sama persis dengan pattern yang dipakai di halaman admin fines (`admin/loans/fines.blade.php`).

**Kenapa server-side?**
- Pagination tetap berfungsi — filter berlaku di query, pagination otomatis menyesuaikan
- Tidak perlu embed semua data ke JS (pattern yang lebih berat)
- Konsisten dengan codebase yang sudah ada

**Kenapa dua dropdown terpisah (bukan satu dropdown kombinasi)?**
- User mungkin ingin filter "semua transaksi pending" tanpa peduli tipenya
- User mungkin ingin filter "topup" tanpa peduli statusnya
- Dua dimensi filter independen memberikan fleksibilitas lebih baik

## Architecture

### Data Flow

```
User pilih filter → Submit Form GET
    ↓
WalletController@index(Request $request)
    ↓
Query Builder: walletTransactions()
    → where('type', $request->type) [optional]
    → where('status', $request->status) [optional]
    → latest()->paginate(10)
    ↓
Return view + paginated results with applied filters
    ↓
Filter bar menampilkan value yang sedang aktif (via request())
    Reset link muncul jika ada filter aktif
```

### Component Tree (View)

```
wallet/index.blade.php
├── Header
├── Filter Bar (NEW)
│   ├── <select name="type"> — dropdown tipe transaksi
│   ├── <select name="status"> — dropdown status
│   ├── Tombol "Filter"
│   └── Link "Reset" (muncul jika ada filter aktif)
├── Transaction List (existing, no changes)
│   └── Paginated items
└── Pagination (existing, no changes)
```

## Components

### 1. Controller — `WalletController@index`
**Perubahan**: Tambah parameter `Request $request`, tambah filter logic sebelum query.

Filter logic:
```php
$query = auth()->user()->walletTransactions();

if ($request->filled('type')) {
    $query->where('type', $request->type);
}
if ($request->filled('status')) {
    $query->where('status', $request->status);
}

$transactions = $query->latest()->paginate(10);
```

### 2. View — `wallet/index.blade.php`
**Perubahan**: Tambah filter bar di atas transaction list (di dalam div `lg:col-span-3`, sebelum `bg-white rounded-2xl`).

Filter bar layout:
- Horizontal flex row, wrap on mobile
- Dropdown tipe transaksi (styling konsisten dengan form elements yang ada)
- Dropdown status
- Tombol "Filter" (styling konsisten dengan tombol lain)
- Link "Reset" (hanya muncul jika ada filter yang aktif)

Existing transaction list, pagination, dan komponen lain **tidak berubah**.

### 3. Translations — `lang/*.json`
Keys baru (tambah ke semua file bahasa untuk konsistensi):

| Key | ID | EN |
|---|---|---|
| `wallet_filter_type` | Filter Tipe | Filter Type |
| `wallet_filter_status` | Filter Status | Filter Status |
| `wallet_filter_all_types` | Semua Tipe | All Types |
| `wallet_filter_all_status` | Semua Status | All Status |
| `wallet_filter_btn` | Filter | Filter |
| `wallet_filter_reset` | Reset | Reset |

## Data Flow

1. **User** memilih opsi di dropdown type dan/atau status
2. **User** klik tombol "Filter"
3. **Browser** submit Form GET ke `route('user.wallet.index')` dengan query params `?type=topup&status=pending`
4. **WalletController@index** membaca `$request->type` dan `$request->status`
5. **Query Builder** menambahkan `where` clause jika parameter diisi
6. **Paginator** menyesuaikan total halaman berdasarkan hasil filter
7. **View** render filter bar dengan state yang aktif (`request('type')` untuk `selected`)
8. **View** menampilkan link "Reset" jika ada parameter filter di URL

## Error Handling

- **Parameter invalid**: Jika `type` diisi nilai yang tidak dikenal, query mengembalikan empty collection — tidak crash. Tidak perlu validasi eksplisit karena hanya digunakan di `where` clause.
- **Parameter kosong**: `$request->filled()` memastikan filter hanya jalan kalau ada value. String kosong dilewati.
- **Pagination out of range**: Paginator Laravel otomatis handle ini — return 404 untuk halaman yang melebihi total.

## Testing Strategy

1. **Unit test** WalletController@index:
   - Tanpa filter → return semua transaksi user
   - Filter `type=topup` → hanya transaksi topup
   - Filter `status=pending` → hanya transaksi pending
   - Filter `type=withdraw&status=pending` → hanya withdraw pending
   - Filter invalid type → empty collection (404 pada pagination)
2. **Browser test** (jika ada):
   - Pilih filter → submit → URL mengandung query params
   - Klik Reset → URL bersih tanpa params
   - Filter aktif + pagination → filter persist di halaman 2

## Open Questions

- (none) — desain sudah straightforward dengan pattern yang sudah ada
