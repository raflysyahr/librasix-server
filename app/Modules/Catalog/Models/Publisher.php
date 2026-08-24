<?php
namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\AssetHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Publisher extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'city', 'website'];

    public function books()
    {
        return $this->hasMany(Book::class);
    }

    public function getLogoUrlAttribute(): string
    {
        return AssetHelper::image($this->logo ?? null, 'images/default-publisher.png');
    }
}
