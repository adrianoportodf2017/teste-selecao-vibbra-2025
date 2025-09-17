<?php
// app/Models/Deal.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Deal extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'type',
        'value',
        'description',
        'trade_for',
        'lat',
        'lng',
        'address',
        'city',
        'state',
        'zip_code',
        'urgency_type',
        'urgency_limit_date'
    ];
    protected $casts = [
        'value' => 'decimal:2',
        'urgency_limit_date' => 'date',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function photos()
    {
        return $this->hasMany(DealPhoto::class);
    }
    public function bids()
    {
        return $this->hasMany(Bid::class);
    }
    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
