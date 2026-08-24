<?php

namespace App\Modules\Review\Models;

use App\Modules\User\Models\User;
use App\Modules\Catalog\Models\Book;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'book_id', 'rating', 'review', 'is_flagged'
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_flagged' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
