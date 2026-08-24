<?php

namespace App\Modules\Loan\Models;

use App\Modules\User\Models\User;
use App\Modules\Catalog\Models\Book;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LoanRequest extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'book_id', 'status', 'reason', 'admin_note'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
