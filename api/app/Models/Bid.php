<?php
// app/Models/Bid.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Bid extends Model
{
    use HasFactory;
    protected $fillable = ['deal_id', 'user_id', 'accepted', 'value', 'description'];
    protected $casts = ['accepted' => 'boolean', 'value' => 'decimal:2'];
    public function deal()
    {
        return $this->belongsTo(Deal::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
