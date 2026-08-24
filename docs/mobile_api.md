# 📱 Spesifikasi API Mobile App — LibraSix OAuth2

> Dokumen ini berisi spesifikasi API yang akan dipakai oleh aplikasi mobile (Android).
> Disusun dari kode aktual: `routes/api.php`, `OAuthTokenController.php`, `AdminLoanController.php`, `AdminUserController.php`, `EnsureAdminApi.php`.
> Berlaku per: 2026-08-04 (Step 1-8 selesai).

## Daftar Isi

- [Ringkasan Endpoint](#ringkasan-endpoint)
- [Base URL](#base-url)
- [1. Login — Authorization Code + PKCE (Web Custom Tabs)](#1-login--authorization-code--pkce-web-custom-tabs)
- [2. Silent Re-Auth — Refresh Token (Rotating)](#2-silent-re-auth--refresh-token-rotating)
- [3. Admin API](#3-admin-api-khusus-role-admin)
- [Format Error Standar](#format-error-standar)
- [Security Checklist untuk Developer App](#security-checklist-untuk-developer-app)
- [Gap: User API (belum ada)](#gap-user-api-belum-ada)

---

## Ringkasan Endpoint

| # | Endpoint | Auth | Rate Limit | Fungsi |
|---|---|---|---|---|
| 1 | `POST /api/oauth/token` | ❌ Public | 20/menit/IP | Login: tukar code → token |
| 2 | `POST /api/oauth/refresh` | ❌ Public (refresh token) | 5/menit/IP | Refresh token silent re-auth |
| 3 | `GET /api/admin/loans` | 🔐 Bearer `admin` | 30/menit/IP | List peminjaman |
| 4 | `GET /api/admin/loans/{loan}` | 🔐 Bearer `admin` | 30/menit/IP | Detail peminjaman |
| 5 | `GET /api/admin/users` | 🔐 Bearer `admin` | 30/menit/IP | List user |
| 6 | `GET /api/admin/users/{user}` | 🔐 Bearer `admin` | 30/menit/IP | Detail user |
| 7 | `POST /api/admin/users/{user}/revoke-devices` | 🔐 Bearer `admin` | 30/menit/IP | Force logout user |

---

## Base URL

```
Production : https://{domain}/api
Development: http://127.0.0.1:8030/api
```

---

## 1. Login — Authorization Code + PKCE (Web Custom Tabs)

Alur dua tahap (web → API).

### Tahap A — Buka Browser (Custom Tabs)

```
GET {base}/oauth/authorize?client_id=librasix-mobile&redirect_uri=https://library.app/oauth/callback&response_type=code&code_challenge={S256}&code_challenge_method=S256
```

| Parameter | Wajib | Keterangan |
|---|---|---|
| `client_id` | ✅ | `librasix-mobile` (dari config) |
| `redirect_uri` | ✅ | `https://library.app/oauth/callback` (exact-match) |
| `response_type` | ✅ | `code` |
| `code_challenge` | ✅ | `base64url(sha256(code_verifier))` — **tanpa padding `=`** |
| `code_challenge_method` | ✅ | `S256` |

User login di halaman web → klik **Izinkan** → redirect ke:

```
https://library.app/oauth/callback?code={authorization_code}
```

App Links menangkap redirect ini (bukan custom URI scheme).

### Tahap B — Tukar Code → Token

```
POST /api/oauth/token
Content-Type: application/json
```

**Request:**

```json
{
  "grant_type": "authorization_code",
  "code": "kX9f2mQp...",
  "code_verifier": "verifier-raw-43-characters-minimum",
  "redirect_uri": "https://library.app/oauth/callback",
  "client_id": "librasix-mobile"
}
```

**Response 200:**

```json
{
  "access_token": "12|abc...z...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "raw-re...char",
  "user": {
    "id": 1,
    "name": "Budi Santoso",
    "email": "budi@mail.com",
    "role": "admin",
    "username": "budi"
  }
}
```

**Error (400):**

```json
{ "error": "invalid_grant", "error_description": "PKCE verification failed." }
```

| Error Code | Status | Penyebab |
|---|---|---|
| `invalid_request` | 400 | Parameter wajib kurang |
| `invalid_client` | 400 | `client_id` salah |
| `invalid_grant` | 400 | Code expired / sudah dipakai / PKCE gagal / redirect mismatch |
| `invalid_grant` | 400 | `Authorization code already used.` (double-use ditolak atomically) |

**⚠️ Wajib di-app:**

- Simpan `access_token` + `refresh_token` di **Secure Storage** (EncryptedSharedPreferences/Keystore)
- `code_verifier` harus di-generate di **device** (≥43 char, acak) — jangan dikirim dari server
- Code challenge: `rtrim(strtr(base64_encode(hash('sha256', verifier, true)), '+/', '-_'), '=')`

---

## 2. Silent Re-Auth — Refresh Token (Rotating)

```
POST /api/oauth/refresh
Content-Type: application/json
```

**Request:**

```json
{ "refresh_token": "raw-re...char" }
```

**Response 200** — SAMA dengan token exchange, token lama **langsung mati** (rotasi):

```json
{
  "access_token": "***",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "refres...char",
  "user": { "...": "..." }
}
```

**Error (401):**

```json
{ "error": "invalid_grant", "error_description": "Refresh token reused; please retry with the latest token." }
```

**⚠️ Wajib di-app (mutex pattern):**

- **Tepat 1 retry** saat 401 (jaringan dobel → grace window 10 detik ditoleransi)
- Pakai **mutex**: 2 request paralel yang kena 401 harus pakai refresh yang SAMA — yang kalah dapat `refresh_token_reused` → otomatis semua sesi user di-revoke (anti-bocor)
- Kalau refresh gagal → **logout paksa**, suruh login ulang

| Kondisi | Status | Aksi App |
|---|---|---|
| Refresh sukses | 200 | Simpan token baru, buang yang lama |
| Reuse dalam 10 detik (grace) | 401 | Retry sekali dengan token terbaru |
| Reuse di luar grace | 401 | **Semua sesi di-revoke server** → logout paksa |
| Refresh expired (>30 hari) | 401 | Login ulang |

---

## 3. Admin API (Khusus role `admin`)

Semua endpoint di bawah butuh header:

```
Authorization: Bearer ***
Accept: application/json
```

**Verifikasi middleware `EnsureAdminApi` (3 lapis):** role `isAdmin()` ✅ → bearer token wajib ✅ → ability literal `admin` di DB ✅.

### 3.1 `GET /api/admin/loans` — List Peminjaman

**Query params (semua opsional):**

| Param | Tipe | Contoh |
|---|---|---|
| `status` | string | `active`, `returned`, `overdue`, `pending` |
| `user_id` | int | `5` |
| `search` | string | `LB-2026-001` atau nama user |
| `date_from` | date | `2026-08-01` (filter `loan_date >=`) |
| `date_to` | date | `2026-08-31` |
| `per_page` | int | `20` (default 20) |

**Response 200:**

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "loan_code": "LB-2026-0001",
      "user_id": 5,
      "book_id": 12,
      "status": "active",
      "loan_date": "2026-07-20",
      "due_date": "2026-08-03",
      "return_date": null,
      "is_extended": false,
      "fine_amount": null,
      "fine_paid": false,
      "deposit_status": "paid",
      "user": { "id": 5, "name": "Budi", "email": "budi@mail.com", "username": "budi" },
      "book": { "id": 12, "title": "Laskar Pelangi", "isbn": "9789793062792", "risk_level": "low" }
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 1,
    "last_page": 1
  }
}
```

### 3.2 `GET /api/admin/loans/{loan}` — Detail Peminjaman

**Response 200** (data lengkap + denda):

```json
{
  "success": true,
  "data": {
    "id": 1,
    "loan_code": "LB-2026-0001",
    "status": "overdue",
    "loan_date": "2026-07-01",
    "due_date": "2026-07-15",
    "return_date": null,
    "pickup_at": "2026-07-01 09:00:00",
    "is_extended": false,
    "days_remaining": null,
    "days_overdue": 20,
    "fine_amount": 20000,
    "fine_paid": false,
    "unpaid_fine": 20000,
    "overdue_fine": 20000,
    "deposit_amount": 50000,
    "deposit_status": "paid",
    "current_page": 12,
    "total_pages": 320,
    "user": { "id": 5, "name": "Budi", "email": "budi@mail.com", "username": "budi", "phone": "0812..." },
    "book": { "id": 12, "title": "Laskar Pelangi", "isbn": "9789793062792", "author_id": 3, "late_fee_per_day": 1000, "risk_level": "low" },
    "book.author": { "id": 3, "name": "Andrea Hirata" }
  }
}
```

> Catatan: `unpaid_fine` = denda belum bayar saat status returned; `overdue_fine` = denda berjalan saat masih active/overdue.

### 3.3 `GET /api/admin/users` — List User

**Query params:** `search` (name/email/username, LIKE), `role` (`admin`/`user`), `per_page`

**Response 200:**

```json
{
  "success": true,
  "data": [
    {
      "id": 5,
      "name": "Budi Santoso",
      "username": "budi",
      "email": "budi@mail.com",
      "role": "user",
      "is_active": true,
      "loans_count": 12,
      "active_loans_count": 2,
      "overdue_loans_count": 1
    }
  ],
  "meta": { "current_page": 1, "per_page": 20, "total": 5, "last_page": 1 }
}
```

### 3.4 `GET /api/admin/users/{user}` — Detail User

**Response 200:**

```json
{
  "success": true,
  "data": {
    "id": 5,
    "name": "Budi Santoso",
    "username": "budi",
    "email": "budi@mail.com",
    "phone": "081234567890",
    "role": "user",
    "is_active": true,
    "created_at": "2026-01-15 09:30:00",
    "loans_count": 12,
    "active_loans_count": 2,
    "overdue_loans_count": 1,
    "wallet": { "balance": 250000, "deposit": 100000 },
    "recent_loans": [
      { "id": 1, "loan_code": "LB-2026-0001", "status": "active", "book": { "id": 12, "title": "Laskar Pelangi", "isbn": "9789793062792" } }
    ]
  }
}
```

### 3.5 `POST /api/admin/users/{user}/revoke-devices` — Force Logout

**Request:** tanpa body (token admin sebagai auth)

**Response 200:**

```json
{
  "success": true,
  "data": {
    "revoked_count": 2,
    "message": "2 sesi device telah dicabut untuk user Budi Santoso."
  }
}
```

→ Semua PAT user dihapus (DELETE, bukan update `revoked_at`) — semua device user langsung logout.

---

## Format Error Standar

### OAuth endpoints (`/api/oauth/*`)

```json
{ "error": "invalid_grant", "error_description": "..." }
```

### Admin API (`/api/admin/*`)

```json
{ "success": false, "message": "..." }
```

| Status | Message | Arti |
|---|---|---|
| 401 | `Unauthenticated.` | Tanpa token / token invalid |
| 401 | `Admin API memerlukan bearer token.` | Session cookie dipakai, bukan bearer |
| 401 | `Token tidak ditemukan.` | Token ID tidak ada di DB |
| 403 | `Akses ditolak.` | User bukan admin |
| 403 | `Token tidak memiliki akses admin.` | Ability `reader` atau `*` (bukan `admin`) |
| 429 | — | Rate limit 30/menit/IP |

---

## Security Checklist untuk Developer App

- [ ] PKCE verifier di-generate per-login di device (jangan pernah di-log)
- [ ] Token disimpan di Secure Storage, **tidak pernah** di SharedPreferences/plaintext
- [ ] Semua request API pakai `Authorization: Bearer ***` + `Accept: application/json`
- [ ] Refresh pakai **mutex + tepat 1 retry** → 401 kedua = logout paksa
- [ ] `code_challenge` = URL-safe base64 **tanpa padding** (mismatch = error 400)
- [ ] App Links: `https://library.app/oauth/callback` dengan `assetlinks.json` + `autoVerify` (Step 10 — belum dikerjakan)

---

## Gap: User API (belum ada)

API di atas **hanya auth + admin**. Endpoint untuk **user biasa** (katalog buku, pinjam, wallet, denda, riwayat) **belum dibuat** — semua masih route web (session-based).

Kalau mobile app mau dipakai user umum, perlu step tambahan: **User API** (`/api/books`, `/api/loans`, `/api/wallet`, dll) dengan pola yang sama:

- Sanctum bearer token + ability `reader`
- Format response: `{success: true, data, meta}`
- Middleware `auth:sanctum` + cek ability `reader`
- Rate limit per endpoint (misal `throttle:60,1`)
- Error format: `{success: false, message}`
