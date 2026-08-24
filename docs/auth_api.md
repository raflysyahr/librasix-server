# Auth & API Plan — LibraSix (Cosmic Library) — REVISI

> **Revisi dari plan asli.** Perubahan utama: PKCE dinaikkan jadi wajib di MVP (bukan
> tambahan opsional), App Links menggantikan custom URI scheme untuk production,
> validasi `redirect_uri` dipindah ke awal alur, refresh token dipisah dari access
> token, dan ditambah halaman revocation + rate limiting khusus endpoint OAuth.

---

## 1. Kebutuhan

- Web saat ini login **email + password saja**.
- Next version: web mendukung platform lain (Google, Facebook, dll).
- Mobile app: login pakai cara yang sama (Google/FB), PLUS login dengan LibraSix web —
  artinya di mobile **tidak perlu login manual username/password**,
  tapi bisa **redirect ke web** dan setelah approve di web, mobile **otomatis dapat sesi login**.

---

## 2. Audit Kondisi Aktual (bukti konkret)

| Item | Status |
|---|---|
| Auth | **Custom** `LoginController` (email+password), guard `web` session-based — bukan Breeze/Fortify |
| Sanctum | Terinstall (`laravel/sanctum: ^4.0`) tapi **migration `personal_access_tokens` BELUM ada** → belum aktif |
| Socialite | **TIDAK ada** — tidak ada package Google/FB login |
| User model | `fillable` tanpa kolom social (`provider`, `provider_id`) |
| Rate limit | Sudah ada di login (`throttle:10,1` + brute force counter) |

**File terkait:**
- `app/Modules/User/Controllers/Auth/LoginController.php` — login email+password, session-based, redirect admin → `admin.dashboard`, user → `home`
- `app/Modules/User/Routes/web.php` — `GET/POST /login` (throttle:10,1), `POST /logout`, register, email verification
- `app/Modules/User/Models/User.php` — `$fillable`: username, name, email, password, role, avatar, phone, address, is_active, phone_verified, phone_verify_code, phone_verify_expires_at
- `config/auth.php` — guard `web`, provider `users`

---

## 3. Kesimpulan: YA BISA — Pattern OAuth2 Authorization Code Flow + PKCE

Alur yang diminta (mobile redirect ke web → approve → mobile dapat sesi) **persis OAuth2
Authorization Code flow dengan PKCE** — pattern wajib untuk native/mobile app menurut
[RFC 8252 (OAuth 2.0 for Native Apps)](https://datatracker.ietf.org/doc/html/rfc8252),
karena mobile app dianggap *public client* — tidak bisa menyimpan client secret dengan aman
(APK selalu bisa di-decompile).

```
[Mobile App] --0. generate code_verifier + code_challenge (PKCE)
[Mobile App] --1.buka URL--> [Web LibraSix: /oauth/authorize?...&code_challenge=...]
                              (user login email/pw ATAU Google/FB di browser web)
                              (server validasi redirect_uri ke allowlist SEBELUM tampil approve)
[Web] --2. user approve--> redirect ke app: https://library.app/oauth/callback?code=XXXX
                            (App Link, bukan custom scheme — lihat §4 Lapis 3)
[Mobile] --3. tukar code + code_verifier--> POST /api/oauth/token {code, code_verifier}
[Web] --4. verifikasi code_verifier vs code_challenge--> return
       {access_token, refresh_token, user} → mobile simpan token
```

**Kenapa PKCE wajib, bukan opsional:** tanpa PKCE, kalau app lain di HP yang sama berhasil
mendaftarkan diri untuk custom URI scheme yang sama (`librasix://callback` bisa diklaim
app manapun), attacker berpotensi intercept `code` dan menukarnya jadi token. PKCE membuat
`code` yang dicuri tidak berguna tanpa `code_verifier` asli yang hanya dipegang app pemohon.

---

## 4. Rencana 3 Lapis

### LAPIS 1 — Social Login di Web (Google, FB, dll) — `GLOBAL/CRITICAL`

| # | File | Perubahan |
|---|---|---|
| 1 | `composer.json` | Tambah `laravel/socialite` |
| 2 | `config/services.php` | Config `google`, `facebook`, `github` (client_id/secret dari `.env`) |
| 3 | `.env` | `GOOGLE_CLIENT_ID/SECRET`, `FACEBOOK_*`, dll |
| 4 | User model | Tambah kolom (migration): `provider`, `provider_id` (unique index `provider+provider_id`) |
| 5 | Route baru | `GET /auth/{provider}/redirect`, `GET /auth/{provider}/callback` |
| 6 | Controller baru | `Auth\SocialiteController` — cek user by `provider_id`, kalau belum ada → create/attach ke akun (atau auto-register), login session |
| 7 | Blade login | Tambah tombol "Login dengan Google/Facebook" |
| 8 | LoginController | Jangan ubah — flow lama tetap jalan (backward compatible) |

**Keamanan:**
- kolom `provider_id` wajib unique per provider
- `email` dari provider dicek dulu — kalau email sudah dipakai akun biasa → **link ke akun itu** (dengan konfirmasi) bukan create ganda

### LAPIS 2 — API Token untuk Mobile (Sanctum) — `GLOBAL/CRITICAL`

| # | File | Perubahan |
|---|---|---|
| 1 | Migration | `personal_access_tokens` (Sanctum) |
| 2 | User model | Tambah trait `HasApiTokens` |
| 3 | `config/sanctum.php` | Publish + config (expiry, abilities) |
| 4 | *(baru)* Migration | Kolom tambahan token: `refresh_token_hash`, `refresh_expires_at` — lihat §4 Lapis 3 poin refresh |

### LAPIS 3 — "Login via Web" untuk Mobile (OAuth2 + PKCE) — `GLOBAL/CRITICAL`

| # | File | Perubahan |
|---|---|---|
| 1 | Route baru | `GET /oauth/authorize?client_id=&redirect_uri=&state=&code_challenge=&code_challenge_method=S256` |
| 2 | *(baru)* Middleware/validasi | **Validasi `redirect_uri` exact-match ke allowlist SEBELUM render halaman apapun** — termasuk sebelum redirect ke `/login`. Kalau tidak match, tampilkan error generik, jangan redirect sama sekali. |
| 3 | Controller baru | `Auth\OAuthAuthorizeController` — user belum login → redirect ke `/login?next=/oauth/authorize...`; sudah login → halaman **approve** ("Izinkan App Android mengakses akunmu?" + info device/IP peminta, lihat poin keamanan) |
| 4 | Route baru | `POST /oauth/approve` — mark approved, generate `code` (simpan `code_challenge` terkait) |
| 5 | Route baru | `POST /api/oauth/token` — terima `{code, code_verifier}` → validasi code (1x pakai, TTL 5 menit) **DAN** validasi `SHA256(code_verifier) == code_challenge` → buat Sanctum access token (short-lived, misal 1 jam) + refresh token (long-lived, misal 90 hari, hashed di DB) → return `{access_token, refresh_token, expires_in, user}` |
| 6 | Route baru | `POST /api/oauth/refresh` — terima `{refresh_token}` → validasi hash & belum expire/revoked → terbitkan access_token baru (dan opsional refresh_token baru — *rotating refresh token*, lebih aman dari refresh token statis) |
| 7 | Table baru | `oauth_codes` (atau cache): `id, user_id, client_id, redirect_uri, code_hash, code_challenge, expires_at, used` |
| 8 | Route/App Links | `https://library.app/oauth/callback` (**App Link terverifikasi**, bukan custom scheme `librasix://`) — lihat poin App Links di bawah |
| 9 | **Redirect URI allowlist** | `config('oauth.redirect_uris')` — hanya URI terdaftar yang boleh terima code (cegah token leak); dicek di awal (poin 2), bukan cuma saat tukar code |
| 10 | *(baru)* Halaman web | `/settings/connected-apps` — user lihat & **cabut akses** (revoke) aplikasi yang terhubung, mirip "Third-party apps" di akun Google |
| 11 | *(baru)* Rate limit | `throttle` khusus untuk `/api/oauth/token`, `/api/oauth/refresh`, `/oauth/approve` — terpisah dari throttle login biasa, karena ini target brute-force `code`/`refresh_token` |
| 12 | Android app | `AuthSessionClient` — **Custom Tabs** buka `/oauth/authorize` dengan PKCE `code_challenge`, terima App Link callback, tukar via `/api/oauth/token` dengan `code_verifier`, simpan `access_token` + `refresh_token` di **EncryptedSharedPreferences** |

#### Kenapa App Links, bukan custom URI scheme

Custom scheme (`librasix://callback`) bisa didaftarkan **app Android lain siapapun** untuk
intent-filter yang sama — Android tidak mencegah duplikasi custom scheme antar app, sehingga
app jahat bisa berebut menerima callback berisi `code`. **Android App Links**
(`https://library.app/oauth/callback` + `assetlinks.json` terverifikasi di server) hanya bisa
diklaim oleh pemilik domain terverifikasi — jauh lebih aman untuk produksi. Ini sebaiknya
dikerjakan dari awal MVP, bukan ditunda "untuk production nanti", karena assetlinks.json tidak
butuh usaha besar dan menutup celah nyata.

**Alur detail mobile (direvisi dengan PKCE + refresh token):**
1. Android generate `code_verifier` (random, disimpan lokal) + `code_challenge = SHA256(code_verifier)`
2. `CustomTabsIntent` buka `https://library.app/oauth/authorize?redirect_uri=https%3A%2F%2Flibrary.app%2Foauth%2Fcallback&state=random&code_challenge=...&code_challenge_method=S256`
3. Server validasi `redirect_uri` ke allowlist **dulu** — baru lanjut ke cek login
4. Kalau belum login di web → halaman login biasa (email/pw atau Google/FB) → setelah login redirect balik ke authorize
5. Halaman approve muncul (dengan info device/IP peminta) → user tap "Izinkan"
6. Server buat `code` (random, hash + `code_challenge` disimpan, TTL 5 menit, single-use) → redirect via App Link ke `https://library.app/oauth/callback?code=XXXX&state=...`
7. Android OS catch App Link (bukan custom scheme) → `POST /api/oauth/token {code, code_verifier}` → server verifikasi `SHA256(code_verifier) == code_challenge` tersimpan → dapat `access_token` (short-lived, ~1 jam) + `refresh_token` (long-lived, ~90 hari) + `user` JSON
8. Semua request berikutnya: `Authorization: Bearer <access_token>` → middleware `auth:sanctum` + cek role (admin/user)
9. Access token expired → app diam-diam panggil `POST /api/oauth/refresh {refresh_token}` → dapat access_token baru, **tanpa buka browser**
10. Refresh token expired/di-revoke user lewat `/settings/connected-apps` → baru app perlu buka `/oauth/authorize` lagi

**Keamanan kunci (direvisi):**
- `state` random per request → cegah CSRF/callback forgery
- **PKCE (`code_challenge`/`code_verifier`, S256) — WAJIB, bukan opsional** → cegah code interception attack
- `code` single-use + TTL 5 menit → cegah replay
- `redirect_uri` allowlist, **divalidasi exact-match sebelum halaman apapun ditampilkan** → cegah attacker daftarkan URI sendiri atau bikin user approve ke URI palsu
- **App Links** (bukan custom scheme) → cegah app jahat intercept callback
- Access token short-lived (~1 jam) + refresh token terpisah (~90 hari, rotating) → mengurangi dampak token bocor, tanpa memaksa user re-login browser tiap jam
- Halaman approve tampilkan info device/IP peminta → mitigasi social engineering
- Rate limit khusus endpoint OAuth (terpisah dari throttle login) → cegah brute-force code/refresh token
- Halaman "Aplikasi Terhubung" untuk revoke akses → kontrol pengguna + wajib untuk review Play Store

---

## 5. Struktur File Baru

```
app/
├── Modules/
│   ├── Loan/
│   │   ├── Controllers/Api/AdminLoanController.php    ← (dari plan API admin sebelumnya, optional)
│   │   └── Routes/api.php                              ← (optional)
│   └── User/
│       ├── Controllers/
│       │   ├── Auth/SocialiteController.php            ← LAPIS 1
│       │   ├── Auth/OAuthAuthorizeController.php       ← LAPIS 3
│       │   └── Settings/ConnectedAppsController.php    ← LAPIS 3 (revoke, baru)
│       └── Routes/web.php                              ← tambah /auth/{provider}, /oauth/*, /settings/connected-apps
database/
├── migrations/
│   ├── create_personal_access_tokens_table.php         ← LAPIS 2 (Sanctum)
│   ├── add_provider_to_users_table.php                 ← LAPIS 1
│   ├── create_oauth_codes_table.php                    ← LAPIS 3 (+ kolom code_challenge)
│   └── add_refresh_token_to_personal_access_tokens.php ← LAPIS 3 (baru)
public/.well-known/
└── assetlinks.json                                     ← LAPIS 3 (App Links verification, baru)
config/
├── services.php                                        ← social login credentials
├── sanctum.php                                         ← publish Sanctum config
└── oauth.php                                           ← redirect_uris allowlist, PKCE required flag
```

---

## 6. Rekomendasi Prioritas (direvisi)

**MVP (Lapis 2 + 3, dengan PKCE & App Links wajib sejak awal — bukan retrofit nanti):**
1. Aktifkan Sanctum (migration + `HasApiTokens`)
2. `assetlinks.json` + App Links setup (jangan ditunda — biaya kecil, celah keamanan besar kalau diabaikan)
3. `GET /oauth/authorize` (dengan validasi `redirect_uri` allowlist di awal + PKCE `code_challenge`) + approve page (+ info device)
4. `POST /api/oauth/token` (verifikasi PKCE) — kembalikan access_token + refresh_token
5. `POST /api/oauth/refresh` — silent refresh tanpa buka browser
6. Halaman `/settings/connected-apps` (revoke)
7. Rate limiting khusus endpoint OAuth
8. `GET /api/loans` + `GET /api/loans/{id}` + `GET /api/users/{id}` (admin-only, dari plan API admin sebelumnya)

**Baru kemudian (Lapis 1):**
9. Socialite Google/FB — flow independent, bisa nambah kapan saja tanpa ganggu OAuth mobile

---

## 7. Risiko & Catatan (direvisi)

- Semua lapis **GLOBAL + CRITICAL** (auth = inti keamanan) → eksekusi bertahap, tiap lapis diverifikasi, jangan sekaligus
- Sanctum migration belum ada → aktifkan dulu
- Halaman approve = halaman baru Blade (perlu i18n 6 locale: en, id, ja, ko, ms, zh)
- **App Links (bukan custom scheme) dari awal** — butuh `assetlinks.json` di server + konfigurasi `AndroidManifest.xml` dengan `autoVerify="true"`; menunda ini ke "nanti production" membuka celah URI hijacking sejak hari pertama rilis
- **PKCE wajib dari awal MVP**, bukan penambahan opsional — tanpa ini, flow OAuth mobile secara teknis tidak mengikuti best practice RFC 8252
- Refresh token disimpan **hashed** di DB (jangan plaintext), sama seperti perlakuan password
- API admin (dari plan `docs/scanner-api.md` / percakapan sebelumnya) bisa digabung: endpoint `GET /api/admin/loans/{loan}`, `GET /api/admin/users/{user}`, dll — protected `auth:sanctum` + role check admin
- Pertimbangkan logging/audit trail khusus untuk approve/revoke OAuth (siapa approve app apa, kapan, dari IP mana) — berguna untuk investigasi kalau ada laporan akun disalahgunakan

---

## 8. Command Maintenance: `oauth:security-report`

Command `php artisan oauth:security-report`
(`app/Console/Commands/OAuthSecurityReportCommand.php`) merangkum kondisi
keamanan OAuth untuk monitoring rutin. Tidak butuh argumen/flag.

### Output yang dilaporkan

| Bagian | Sumber | Arti |
|--------|--------|------|
| Reuse incidents (7d / 24h) | `storage/logs/security-*.log`, event `oauth.refresh_token_reuse` | Percobaan memakai refresh token yang sudah dirotasi — indikator utama token dicuri |
| Recent reuse incidents | 5 event terakhir (dipotong 140 karakter) | Detail mentah untuk investigasi |
| Active access tokens | tabel `personal_access_tokens` | Token belum di-revoke dan belum lewat `expires_at` |
| Active refresh tokens | kolom `refresh_token_hash` + `refresh_expires_at` | Refresh token yang masih valid |
| Sessions per user (top 5) | agregasi per `tokenable_id` | User dengan sesi terbanyak — deteksi anomali |
| Active device families | distinct `oauth_family_id` (belum revoked) | Jumlah device/login yang masih aktif |

### Kapan dijalankan

- Rutin via cron/scheduler sebagai health check harian.
- Wajib diperiksa setelah ada laporan keamanan (user curiga akunnya disalahgunakan).
- **Reuse incidents > 0** berarti ada percobaan pakai refresh token lama.
  Cek detail log, lalu revoke device terkait bila perlu — dari sisi user via
  `/user/settings/connected-apps`, atau dari admin via
  `POST /api/admin/users/{user}/revoke-devices`.
