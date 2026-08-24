<?php
namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\AssetHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Author extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'bio', 'photo'];

    public function books()
    {
        return $this->hasMany(Book::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        return AssetHelper::image($this->photo, 'images/default-author.png');
    }
}
