<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuestNotification extends Model
{
    protected $fillable = ['user_id', 'type', 'quest_id', 'quest_title', 'party_id', 'party_name', 'read_at'];
    protected $casts    = ['read_at' => 'datetime'];

    public function user()  { return $this->belongsTo(User::class); }
    public function quest() { return $this->belongsTo(Quest::class); }
}
