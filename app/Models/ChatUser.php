<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatUser extends Model
{
    use HasFactory;

    protected $fillable = ['username', 'phone', 'password', 'location'];

    protected $hidden = ['password'];

    public function contacts()
    {
        return $this->hasMany(ChatContact::class, 'user_id');
    }

}
