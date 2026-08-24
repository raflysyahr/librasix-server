# LibraSix

Web aplikasi perpustakaan berbasis Laravel 13.

## Quick Start

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed
npm install
php artisan serve
```

## Akun Default

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@library.com | password |
| User | user@library.com | password |

## Tech Stack

- Laravel 13 + PHP 8.3 (modular monolith: Catalog, Loan, Payment, Review, User)
- MySQL
- TailwindCSS + Alpine.js
- Laravel Sanctum (Personal Access Token — Mobile OAuth & Scanner API)
- Midtrans (payment gateway wallet)

## Dokumentasi

| File | Isi |
|------|-----|
| `DOKUMENTASI.md` | Dokumentasi fitur & aturan bisnis lengkap |
| `docs/mobile_api.md` | Spesifikasi API mobile (OAuth login, Admin API) |
| `docs/auth_api.md` | Desain alur OAuth2 + PKCE untuk login mobile |
| `docs/scanner-api.md` | Spesifikasi API scanner QR perpustakaan |
| `ISSUES.md` | Bug/inkonsistensi yang ditemukan saat audit (belum diperbaiki) |
| `AGENTS.md` | Aturan kerja untuk AI coding agent di project ini |