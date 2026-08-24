# Wallet Transaction Filter — Implementation Plan

**Goal:** Tambah 2 dropdown filter (tipe transaksi + status) ke halaman wallet user, server-side via Form GET.

**Desain:** `thoughts/shared/designs/2026-06-12-wallet-transaction-filter-design.md`

**Arsitektur:** Filter dikirim via Form GET ke `WalletController@index`, query builder menambahkan `where` clause jika parameter diisi, view render filter bar dengan state aktif, dan menampilkan link Reset jika ada filter.

**Keputusan implementasi:**
- `Request $request` di-inject ke `index()` method (backward compatible karena nullable — Laravel auto-resolve)
- Filter menggunakan `$request->filled()` agar string kosong tidak diikutkan
- Translation keys mengikuti 4 keys dari ringkasan user: `wallet_filter_all_types`, `wallet_filter_all_status`, `wallet_filter_btn`, `wallet_filter_reset`
- Styling dropdown konsisten dengan elemen `<select>` di modal withdraw (rounded-xl, border-gray-200, fokus ring amber)
- Link Reset hanya muncul jika `request()->hasAny(['type', 'status'])`

---

## Dependency Graph

```
Batch 1 (parallel — 4 implementers): 1.1, 1.2, 1.3, 1.4
  Semua task independen — tidak ada yang saling import
```

---

## Batch 1: Foundation (parallel — 4 implementers)

Semua task di batch ini TIDAK memiliki dependensi dan bisa dijalankan simultan.

### Task 1.1: Controller — Tambah Filter Logic di `WalletController@index`

**File:** `app/Http/Controllers/WalletController.php`
**Test:** `tests/Feature/WalletControllerTest.php`
**Depends:** none

#### Test Code (`tests/Feature/WalletControllerTest.php`)

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Wallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->wallet = Wallet::factory()->create([
            'user_id' => $this->user->id,
            'balance' => 100000,
            'locked_balance' => 0,
        ]);
    }

    /** @test */
    public function index_returns_all_transactions_without_filter()
    {
        WalletTransaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index'));

        $response->assertStatus(200);
        $response->assertViewHas('transactions');
        $this->assertCount(5, $response->viewData('transactions'));
    }

    /** @test */
    public function index_filters_by_type()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'deposit_lock',
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', ['type' => 'topup']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('topup', $transactions->first()->type);
    }

    /** @test */
    public function index_filters_by_status()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'pending',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'failed',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', ['status' => 'pending']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('pending', $transactions->first()->status);
    }

    /** @test */
    public function index_filters_by_type_and_status_combined()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'pending',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'withdraw',
            'status' => 'success',
        ]);
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', [
            'type' => 'withdraw',
            'status' => 'pending',
        ]));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('withdraw', $transactions->first()->type);
        $this->assertEquals('pending', $transactions->first()->status);
    }

    /** @test */
    public function index_returns_empty_collection_for_invalid_type()
    {
        WalletTransaction::factory()->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.wallet.index', ['type' => 'invalid_type']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(0, $transactions);
    }

    /** @test */
    public function index_ignores_empty_filter_params()
    {
        WalletTransaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'type' => 'topup',
            'status' => 'success',
        ]);

        // Empty string params should be ignored (same as no filter)
        $response = $this->actingAs($this->user)->get(route('user.wallet.index', [
            'type' => '',
            'status' => '',
        ]));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        $this->assertCount(3, $transactions);
    }
}
```

#### Implementation Code

Ubah method `index()` di `app/Http/Controllers/WalletController.php`:

**Sebelum:**
```php
    // Tampilkan halaman wallet
    public function index()
    {
        $user   = auth()->user();
        $wallet       = $user->wallet ?? $user->wallet()->create([
            'balance' => 0, 'locked_balance' => 0,
        ]);

        $pendingTopup = $user->walletTransactions()
        ->where('type', 'topup')
        ->where('status', 'pending')
        ->latest()
        ->first();

        $transactions = auth()->user()->walletTransactions()
                            ->latest()
                            ->paginate(10);

        return view('wallet.index', compact('wallet', 'transactions','pendingTopup'));
    }
```

**Sesudah:**
```php
    // Tampilkan halaman wallet
    public function index(Request $request)
    {
        $user   = auth()->user();
        $wallet       = $user->wallet ?? $user->wallet()->create([
            'balance' => 0, 'locked_balance' => 0,
        ]);

        $pendingTopup = $user->walletTransactions()
        ->where('type', 'topup')
        ->where('status', 'pending')
        ->latest()
        ->first();

        $query = auth()->user()->walletTransactions();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transactions = $query->latest()->paginate(10);

        return view('wallet.index', compact('wallet', 'transactions', 'pendingTopup', 'request'));
    }
```

**Catatan:** `use Illuminate\Http\Request;` sudah ada di baris 8 file ini, tidak perlu ditambah.

**Verify:** `php artisan test tests/Feature/WalletControllerTest.php`
**Commit:** `feat(wallet): add type and status filter to wallet controller`

---

### Task 1.2: View — Tambah Filter Bar di `wallet/index.blade.php`

**File:** `resources/views/wallet/index.blade.php`
**Test:** none (visual testing via browser)
**Depends:** none

#### Implementation

Tambahkan filter bar di dalam div `bg-white rounded-2xl...` (line 293), SEBELUM div header "Riwayat Transaksi" (line 294).

**Sisipkan setelah line 293** (sebelum `{{-- ── KANAN: Riwayat Transaksi ── --}}` block header div):

```blade
                {{-- ── FILTER BAR ── --}}
                <form action="{{ route('user.wallet.index') }}" method="GET" class="px-5 py-3 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Dropdown Tipe --}}
                        <select name="type"
                            class="w-full sm:w-auto py-2 px-3 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-400 bg-white dark:bg-gray-800 dark:text-white dark:border-gray-600">
                            <option value="">{{ __('wallet_filter_all_types') }}</option>
                            <option value="topup" {{ request('type') === 'topup' ? 'selected' : '' }}>{{ __('wallet_type_topup') }}</option>
                            <option value="deposit_lock" {{ request('type') === 'deposit_lock' ? 'selected' : '' }}>{{ __('wallet_type_deposit_lock') }}</option>
                            <option value="deposit_unlock" {{ request('type') === 'deposit_unlock' ? 'selected' : '' }}>{{ __('wallet_type_deposit_unlock') }}</option>
                            <option value="fine" {{ request('type') === 'fine' ? 'selected' : '' }}>{{ __('wallet_type_fine') }}</option>
                            <option value="withdraw" {{ request('type') === 'withdraw' ? 'selected' : '' }}>{{ __('wallet_type_withdraw') }}</option>
                        </select>

                        {{-- Dropdown Status --}}
                        <select name="status"
                            class="w-full sm:w-auto py-2 px-3 text-xs border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-400 bg-white dark:bg-gray-800 dark:text-white dark:border-gray-600">
                            <option value="">{{ __('wallet_filter_all_status') }}</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                            <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                        </select>

                        {{-- Tombol Filter --}}
                        <button type="submit"
                            class="px-4 py-2 text-xs font-semibold bg-amber-600 hover:bg-amber-800 text-white rounded-xl transition-colors">
                            {{ __('wallet_filter_btn') }}
                        </button>

                        {{-- Link Reset (muncul hanya jika ada filter aktif) --}}
                        @if(request()->hasAny(['type', 'status']))
                            <a href="{{ route('user.wallet.index') }}"
                                class="px-4 py-2 text-xs font-semibold text-gray-500 hover:text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                                {{ __('wallet_filter_reset') }}
                            </a>
                        @endif
                    </div>
                </form>
```

**Lokasi tepat penyisipan:** Antara baris 293 (`<div class="bg-white rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">`) dan baris 294 (`<div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">`).

**Struktur hasil akhir di view (sektor kanan):**
```html
<div class="lg:col-span-3 fade-in-up-delay">                                    <!-- line 292 -->
    <div class="bg-white rounded-2xl shadow-sm border ...">                      <!-- line 293 -->
        {{-- FILTER BAR (BARU) --}}
        <form ...>...</form>                                                    <!-- INSERTED HERE -->

        <div class="px-5 py-4 border-b ...">                                     <!-- line 294 EXISTING -->
            <h2 class="...">{{ __('wallet_transaction_history') }}</h2>          <!-- existing header -->
            ...
        </div>
        ...
    </div>
</div>
```

**Verify:** Buka halaman wallet di browser, pastikan filter bar muncul dengan styling konsisten.
**Commit:** `feat(wallet): add transaction filter bar to wallet page`

---

### Task 1.3: Translasi Indonesia — Tambah 4 Entry Baru di `lang/id.json`

**File:** `lang/id.json`
**Test:** none
**Depends:** none

#### Implementation

Tambah 4 entry baru di akhir file **sebelum** `}` penutup (baris 970).

Sisipkan setelah baris 969 (`"wallet_desc_withdraw": "Request withdraw"`) dan sebelum baris 970 (`}`):

```json
,
    "wallet_filter_all_types": "Semua Tipe",
    "wallet_filter_all_status": "Semua Status",
    "wallet_filter_btn": "Filter",
    "wallet_filter_reset": "Reset"
```

> **PENTING:** Saat menyisipkan, pastikan entry terakhir sebelumnya (`wallet_desc_withdraw`) sudah memiliki koma di akhir. Jika belum, tambahkan koma pada baris `"wallet_desc_withdraw": "Request withdraw"` sebelum menambahkan entry baru.

**Verify:** Buka halaman wallet, pastikan dropdown menampilkan teks "Semua Tipe", "Semua Status", "Filter", "Reset".
**Commit:** `feat(wallet): add Indonesian translations for wallet filter`

---

### Task 1.4: Translasi Inggris — Tambah 4 Entry Baru di `lang/en.json`

**File:** `lang/en.json`
**Test:** none
**Depends:** none

#### Implementation

Tambah 4 entry baru di akhir file **sebelum** `}` penutup (baris 970).

Sisipkan setelah baris 969 (`"wallet_desc_withdraw": "Withdrawal request"`) dan sebelum baris 970 (`}`):

```json
,
    "wallet_filter_all_types": "All Types",
    "wallet_filter_all_status": "All Status",
    "wallet_filter_btn": "Filter",
    "wallet_filter_reset": "Reset"
```

> **PENTING:** Pastikan entry terakhir sebelumnya (`wallet_desc_withdraw`) sudah memiliki koma di akhir. Jika belum, tambahkan koma pada baris `"wallet_desc_withdraw": "Withdrawal request"` sebelum menambahkan entry baru.

**Verify:** Ganti `APP_LOCALE=en` di `.env`, buka halaman wallet, pastikan dropdown menampilkan "All Types", "All Status", "Filter", "Reset".
**Commit:** `feat(wallet): add English translations for wallet filter`

---

## Catatan Implementasi

### Detail Perubahan Controller

`WalletController@index` saat ini (baris 25-43):
- Tidak memiliki parameter `Request $request`
- Query langsung: `auth()->user()->walletTransactions()->latest()->paginate(10)`

Perubahan:
1. Tambah parameter `Request $request` pada method signature
2. Ekstrak query builder ke variabel `$query`
3. Tambah 2 conditional `where` clause sebelum `latest()->paginate(10)`
4. Compact `$request` ke view (untuk eksplisit, meski `request()` helper global sudah tersedia)

### Detail Perubahan View

Filter bar ditempatkan **di dalam** container `bg-white rounded-2xl` yang sama dengan transaction list, sehingga secara visual menyatu sebagai satu card. Posisi tepatnya sebelum header "Riwayat Transaksi" agar user melihat filter dulu sebelum data.

### Alasan Semua Task di Batch Sama

- `WalletController.php` — tidak import view/translasi, perubahan pure logic
- `wallet/index.blade.php` — hanya pakai `request()` helper + `__()` helper (keduanya global Laravel)
- `lang/id.json` dan `lang/en.json` — file JSON murni, tidak saling dependen

### Pattern Styling yang Diikuti

Dropdown filter mengikuti style `<select>` yang sudah ada di modal withdraw (baris 400-408):
```
w-full py-2.5 px-3 text-sm border border-gray-200 rounded-xl
focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-400
```

Dengan penyesuaian:
- `w-full sm:w-auto` — agar full width di mobile, inline di desktop
- `text-xs` — lebih kecil dari `text-sm` karena filter bar lebih padat
- Warna fokus `amber` — konsisten dengan tema wallet (amber/warm)

### Edge Cases

| Skenario | Perilaku |
|---|---|
| Filter tidak dipilih (GET tanpa params) | Query normal, tanpa where clause |
| Filter dipilih lalu direset | Redirect ke `route('user.wallet.index')` tanpa query params |
| Pagination + filter aktif | Pagination link otomatis membawa query params (Laravel built-in) |
| Type invalid | Query mengembalikan empty collection |
| Status invalid | Query mengembalikan empty collection |
| Dark mode | Sudah di-handle oleh class `dark:` pada dropdown |
