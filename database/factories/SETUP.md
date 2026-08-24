# Pemetaan Factory ↔ Model (Struktur Modular)

> Update Agustus 2026: semua model yang punya factory **sudah** memakai trait
> `HasFactory`. Panduan lama "tambahkan HasFactory ke setiap model" sudah
> selesai dikerjakan — dokumen ini kini hanya referensi lokasi.

Setiap factory di `database/factories/` terikat ke model di struktur modul:

| Factory | Model |
|---------|-------|
| `UserFactory` | `App\Modules\User\Models\User` |
| `NotificationFactory` | `App\Modules\User\Models\Notification` |
| `BookFactory` | `App\Modules\Catalog\Models\Book` |
| `AuthorFactory` | `App\Modules\Catalog\Models\Author` |
| `PublisherFactory` | `App\Modules\Catalog\Models\Publisher` |
| `CategoryFactory` | `App\Modules\Catalog\Models\Category` |
| `BookLoanFactory` | `App\Modules\Loan\Models\BookLoan` |
| `LoanRequestFactory` | `App\Modules\Loan\Models\LoanRequest` |
| `BookingFactory` | `App\Modules\Loan\Models\Booking` |
| `WishlistFactory` | `App\Modules\Loan\Models\Wishlist` |
| `ReviewFactory` | `App\Modules\Review\Models\Review` |
| `WalletFactory` | `App\Modules\Payment\Models\Wallet` |
| `WalletTransactionFactory` | `App\Modules\Payment\Models\WalletTransaction` |

Belum punya factory: `Withdrawal`, `LoanQrVerification`.

Kalau menambah factory baru, pastikan modelnya memakai trait
`Illuminate\Database\Eloquent\Factories\HasFactory`.
