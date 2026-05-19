<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserStat extends Model
{
    protected $fillable = ['user_id', 'STR', 'INT', 'DEX', 'WIS', 'CHA', 'VIT'];

    public function user() { return $this->belongsTo(User::class); }
}
