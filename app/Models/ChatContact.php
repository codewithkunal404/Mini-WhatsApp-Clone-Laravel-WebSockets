<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;

class ChatContact extends Model
{
    protected $fillable = ['user_id', 'contact_id'];

    public function contact()
{
    return $this->belongsTo(ChatUser::class, 'contact_id');
}
}