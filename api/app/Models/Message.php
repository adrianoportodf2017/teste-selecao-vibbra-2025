<?php
// app/Models/Message.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

// app/Models/Message.php
class Message extends Model
{
  use HasFactory;

  protected $fillable = ['deal_id','user_id','to_user_id','title','message'];

  public function sender()  { return $this->belongsTo(User::class, 'user_id'); }
  public function receiver(){ return $this->belongsTo(User::class, 'to_user_id'); }
  public function deal()    { return $this->belongsTo(Deal::class); }
}

