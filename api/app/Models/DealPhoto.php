<?php

// app/Models/DealPhoto.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DealPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'deal_id',
        'src',           
        'image_b64',     
        'mime',
        'size',
        'checksum',
    ];
    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }
}
