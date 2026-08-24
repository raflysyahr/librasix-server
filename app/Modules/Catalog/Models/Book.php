<?php
namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\AssetHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'isbn', 'title', 'slug', 'author_id', 'publisher_id', 'category_id',
        'publish_year', 'total_pages', 'language', 'cover', 'ebook_file', 'ebook_pages',
        'synopsis', 'stock', 'available_stock', 'late_fee_per_day', 'fine_multiplier', 'is_active',
        'edition', 'weight', 'width', 'length', 'shelf_location', 'is_featured',
        'risk_level', 'replacement_price'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'weight' => 'decimal:2',
        'width' => 'decimal:1',
        'length' => 'decimal:1',
        'replacement_price' => 'decimal:0',
        'fine_multiplier' => 'integer',
    ];

    public function getRiskLabelAttribute(): string
    {
        return match($this->risk_level) {
            'high' => 'Langka',
            'medium' => 'Terbatas',
            default => 'Umum',
        };
    }

    public function getRiskColorAttribute(): string
    {
        return match($this->risk_level) {
            'high' => 'red',
            'medium' => 'orange',
            default => 'green',
        };
    }

    public function getMaxLoanAttribute(): int
    {
        return match($this->risk_level) {
            'high' => 1,
            'medium' => 2,
            default => 5,
        };
    }

    public function getFineMultiplierAttribute(): int
    {
        return match($this->risk_level) {
            'high' => 3,
            'medium' => 2,
            default => 1,
        };
    }

    public function getReplacementPriceAttribute($value): int
    {
        return $value ?? ($this->late_fee_per_day * 100);
    }

    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    public function publisher()
    {
        return $this->belongsTo(Publisher::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function loans()
    {
        return $this->hasMany(\App\Modules\Loan\Models\BookLoan::class);
    }

    public function reviews()
    {
        return $this->hasMany(\App\Modules\Review\Models\Review::class);
    }

    public function isAvailable(): bool
    {
        return $this->available_stock > 0;
    }

    public function getCoverUrlAttribute(): string
    {
        return AssetHelper::cover($this->cover);
    }

    public function getEbookUrlAttribute(): string
    {
        return AssetHelper::ebook($this->ebook_file);
    }

    public function hasEbook(): bool
    {
        return !empty($this->ebook_file);
    }

    public function requiresDeposit(): bool
    {
        return $this->risk_level === 'high';
    }

    public function getDepositAmountAttribute(): int
    {
        if (!$this->requiresDeposit()) {
            return 0;
        }
        return $this->replacement_price ?? 0;
    }
}
