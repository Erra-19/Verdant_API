<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class GuildTreasury extends Model
{
    public $timestamps = false;
    protected $fillable = ['quest_assignment_id', 'xp_amount', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function questAssignment() { return $this->belongsTo(QuestAssignment::class); }
}
