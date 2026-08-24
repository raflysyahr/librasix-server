# Panduan Menjalankan Feature & Unit Test

## Struktur File Test

```
tests/
├── Feature/
│   ├── AuthTest.php       # Login, Register, Logout
│   ├── BookTest.php       # CRUD Buku (admin & publik)
│   ├── LoanTest.php       # Peminjaman, Perpanjangan, Wishlist, Bookmark
│   ├── ReviewTest.php     # Ulasan buku
│   ├── AdminTest.php      # Dashboard admin, User management, Kategori
│   └── HomeTest.php       # Profil user, Notifikasi
└── Unit/
    └── ModelTest.php      # Logic model: Book, BookLoan, User, Booking
```

## Langkah Setup

### 1. Buat database untuk testing
Di file `.env.testing` (buat jika belum ada):
```env
APP_ENV=testing
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
```

Atau gunakan database MySQL terpisah:
```env
DB_DATABASE=nama_db_testing
```

### 2. Buat Factory yang dibutuhkan
Pastikan factory berikut sudah ada di `database/factories/`:
- `UserFactory.php`
- `BookFactory.php`
- `BookLoanFactory.php`
- `AuthorFactory.php`
- `PublisherFactory.php`
- `CategoryFactory.php`
- `LoanRequestFactory.php`
- `BookingFactory.php`
- `ReviewFactory.php`
- `WishlistFactory.php`
- `NotificationFactory.php`

### 3. Salin file test ke project
```bash
cp AuthTest.php    your-project/tests/Feature/
cp BookTest.php    your-project/tests/Feature/
cp LoanTest.php    your-project/tests/Feature/
cp ReviewTest.php  your-project/tests/Feature/
cp AdminTest.php   your-project/tests/Feature/
cp HomeTest.php    your-project/tests/Feature/
cp ModelTest.php   your-project/tests/Unit/
```

## Menjalankan Test

```bash
# Jalankan semua test
php artisan test

# Jalankan satu file test saja
php artisan test tests/Feature/AuthTest.php

# Jalankan dengan detail output
php artisan test --verbose

# Jalankan test tertentu by nama method
php artisan test --filter test_user_can_login_with_email

# Jalankan hanya Unit test
php artisan test tests/Unit/

# Jalankan hanya Feature test
php artisan test tests/Feature/
```

## Catatan Penting

### Middleware Admin
Test admin mengasumsikan ada middleware yang mengecek `role === 'admin'`
dan mengembalikan `403` jika bukan admin. Pastikan route admin dilindungi:
```php
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    // ...
});
```

### Route Names yang Digunakan
Pastikan nama route ini terdaftar di `routes/web.php`:

| Nama Route | Controller@Method |
|---|---|
| `login`, `register`, `logout` | LoginController, RegisterController |
| `home` | HomeController@index |
| `books.index`, `books.show` | BookController@index, show |
| `admin.books.*` | BookController (admin) |
| `admin.dashboard` | AdminController@dashboard |
| `admin.users.index`, `.stats` | AdminController |
| `admin.categories.*` | CategoryController |
| `admin.loans.approve`, `.reject`, `.return`, `.pay-fine` | LoanController |
| `user.dashboard`, `user.loans`, `user.bookings` | LoanController |
| `user.profile`, `user.profile.update` | HomeController |
| `user.notifications`, `user.notifications.read` | HomeController |
| `user.check-username` | HomeController@checkUsername |
| `loans.request`, `loans.extend`, `loans.bookmark` | LoanController |
| `wishlist.add`, `wishlist.remove` | LoanController |
| `reviews.store`, `reviews.update`, `reviews.destroy` | ReviewController |
