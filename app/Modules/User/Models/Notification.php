<?php
namespace App\Modules\User\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'message', 'type', 'icon', 'is_read', 'action_url'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
