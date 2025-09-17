<?php

// app/Models/Invite.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Invite extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'user_invited', 'name', 'email', 'status'];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
