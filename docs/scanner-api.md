# Scanner QR Verification API

Admin scanner app untuk verify QR code pengembalian buku di library entry point.

---

## Endpoint

```
POST /scanner/verify-qr
```

- **Middleware:** `auth:sanctum` + `scanner.api` + `throttle:scanner-verify` (60/menit per IP)
- **CSRF:** Dikecualikan (via `bootstrap/app.php` `preventRequestForgery(['scanner/*'])`)
- **Auth:** Sanctum Personal Access Token via `Authorization: Bearer {id}|{token}` — mekanisme SAMA dengan OAuth mobile. Hanya token milik akun **admin** (ability literal `admin`) yang bisa scan. Diterbitkan via `php artisan scanner:token --user=<email admin>`.

---

## Provisioning Token Scanner

```bash
# Wajib --user=<email admin> — hanya token milik akun admin yang bisa scan (ability 'admin')
php artisan scanner:token --user=admin@library.com --label="Gerbang Utama"
php artisan scanner:token --user=admin@library.com --revoke   # rotasi: revoke token lama, terbitkan baru
```

Output: **satu baris `plainTextToken`** — simpan sekali di config scanner app, jangan dibagikan.

Token: PAT tanpa expiry, ability `['admin']`, milik akun admin yang ditunjuk. User non-admin ditolak command (pesan error jelas).

> ⚠️ **Catatan keamanan:** token admin = akses admin API penuh + bisa scan. Simpan aman, rotasi via `--revoke` bila bocor.

Revoke jarak jauh: admin API `POST /api/admin/users/{adminUserId}/revoke-devices` (sudah ada).

---

## Request Header

| Header | Value | Wajib? |
|---|---|---|
| `Authorization` | `Bearer {id}\|{token}` — dari `php artisan scanner:token` | **Ya** |
| `Content-Type` | `application/json` | Ya |
| `X-Requested-With` | `XMLHttpRequest` | Tidak (opsional) |

---

## Request Body (JSON)

```json
{
    "token": "42.a1b2c3d4e5f6...32char..."
}
```

| Field | Tipe | Deskripsi |
|---|---|---|
| `token` | string | Gabungan `loan_id` + `.` + `raw_token`. Contoh: `"42.a1b2c3d4..."` |

---

## Parse Token di Server

Di `LoanController::verifyLoanQrScanner(Request $request)`:

| Langkah | Kode | Keterangan |
|---|---|---|
| 1. Validasi auth | `auth:sanctum` + `scanner.api` (middleware) | 401 tanpa token / 403 ability bukan `admin` |
| 2. Parse token | `[$loanId, $rawToken]` = explode('.', $token, 2) | 400 jika format salah |
| 3. Hash token | `hash('sha256', $rawToken)` | Cari di DB |
| 4. Cari verification | `LoanQrVerification::where('token_hash', $hash)->where('used', 0)->where('token_expiry', '>', now())->first()` | 404 jika tidak ditemukan |
| 5. Cari loan | `BookLoan::findOrFail($loanId)` | 404 jika tidak ditemukan |
| 6. Cek status loan | `$loan->status` aktif/pending/overdue | Lanjutkan |
| 7. Set `pickup_at` (jika belum) | Guard: `if (!$loan->pickup_at) $loan->update(['pickup_at' => now()])` | — |
| 8. Return book | `$loan->returnLoan()` (set return_date + refund deposit via wallet owner) | — |
| 9. Mark token used | `$verification->update(['used' => 1])` | — |

---

## Response

### Sukses — 200 OK

```json
{
    "valid": true,
    "loan_code": "LN-2026-0042",
    "message": "QR verifikasi kepemilikan pinjaman success"
}
```

---

### Gagal — 401 Unauthorized (Token Tidak Valid / Tidak Ada)

```json
{ "success": false, "message": "Unauthenticated." }
```

| Kondisi |
|---|
| Tidak ada header `Authorization` |
| `auth:sanctum` gagal resolve token (format salah / token dihapus / expired) |
| `Scanner API memerlukan bearer token.` — header tidak ada |

---

### Gagal — 403 Forbidden (Bukan Token Scanner)

```json
{ "success": false, "message": "Token tidak memiliki akses scanner." }
```

| Kondisi |
|---|
| Token valid tapi ability BUKAN `admin` (misal `reader`, atau `*`) |
| `Format token tidak valid.` / `Token tidak ditemukan.` |

---

### Gagal — 429 Too Many Requests

```json
{ "message": "Too Many Attempts." }
```

| Kondisi |
|---|
| Lebih dari 60 request per menit per IP (`throttle:scanner-verify`) |

---

### Gagal — 400/403/404 (QR Invalid)

| Kondisi | Status |
|---|---|
| Token body tidak mengandung `.` (format salah) | 403 `Format QR tidak valid` |
| `LoanQrVerification` tidak ditemukan (hash tidak cocok) | 403 |
| `LoanQrVerification` sudah `used = 1` | 403 |
| `LoanQrVerification` expired (`token_expiry < now()`) | 403 |
| `BookLoan` dengan `loan_id` tidak ditemukan | 404 |

---

## Konfigurasi yang Diperlukan

### 1. Terbitkan token scanner

```bash
php artisan scanner:token
# Output: 1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

### 2. Isi token di scanner app

Setiap request wajib kirim `Authorization: Bearer 1|xxxxxxxx...`.

---

## Consumed Token Cleanup

Saat `generateQrToken()` dipanggil (setiap load halaman):
1. Hapus semua row `loan_qr_verifications` dengan `used = 0` untuk loan ini (token lama yang expired)
2. Jika ada row dengan `used = 1` untuk loan ini → return `consumed: true` (stop generate, tampilkan badge "sudah digunakan")
3. Buat row baru dengan token hash + expiry +15 menit

---

## Contoh cURL (untuk testing)

```bash
# Sukses
curl -X POST http://127.0.0.1:8000/scanner/verify-qr \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer 1|xxxxxxxxxxxxxxxxxxxxxxxx" \
  -d '{"token":"42.a1b2c3d4e5f6..."}'

# Token salah (bukan admin)
curl -X POST http://127.0.0.1:8000/scanner/verify-qr \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer 2|yyyyyyyyyyyyyyyyyyyy" \
  -d '{"token":"42.a1b2c3d4..."}'

# Tanpa token → 401
curl -X POST http://127.0.0.1:8000/scanner/verify-qr \
  -H "Content-Type: application/json" \
  -d '{"token":"42.a1b2c3d4..."}'
```

---

## Database Schema Reference

```
loan_qr_verifications
├── id              bigint (primary)
├── loan_id         unsigned bigint
├── token_hash      string (SHA256 of raw token)
├── token_expiry    datetime (TTL 15 minutes from generate)
├── used            boolean (default false, single-use)
└── generated_at    datetime
```

**No foreign key** untuk `loan_id` (modular monolith constraint).

> Migration file: `2026_08_04_000001_create_loan_qr_verifications_table.php`
> (tabel ini sebelumnya dibuat manual di production; migration ditambahkan supaya fresh install/test suite konsisten — guard `hasTable` membuatnya aman).

---

## Flow Diagram (Admin Scanner App)

```
[Admin Scan QR]
       │
       ▼
[Parse: LOAN_ID.TOKEN from QR content]
       │
       ▼
[POST /scanner/verify-qr]
  Headers: Authorization: Bearer <scanner token>, Content-Type: application/json
  Body: { "token": "LOAN_ID.TOKEN" }
       │
       ▼
[auth:sanctum + scanner.api]
  ├── 401 ── no/invalid token
  ├── 403 ── ability bukan admin
  └── OK ──► [throttle:scanner-verify 60/min] ──► [Verify token hash + expiry + used]
       │
       ├── OK ──→ set pickup_at (if null) + returnLoan() + mark used + 200
       ├── Expired ────────────────────────────────── 403
       ├── Already Used ───────────────────────────── 403
       ├── Loan Not Found ─────────────────────────── 404
       └── Rate Limited ───────────────────────────── 429
```

---

## Migrasi dari X-Scanner-Token (lama)

| Aspek | Lama | Baru |
|---|---|---|
| Header | `X-Scanner-Token: <secret>` | `Authorization: Bearer <plainTextToken>` |
| Secret | 1 statis untuk semua device | Per-token (revoke 1 device tidak ganggu lain) |
| Provisioning | Edit `.env` + deploy | `php artisan scanner:token` |
| Rotasi | Ganti env + update semua device | `php artisan scanner:token --revoke` |
| Audit | Log `loan_id` saja | + `scanner_user_id` di log |
| Rate limit | ❌ | ✅ 60/menit per IP |
