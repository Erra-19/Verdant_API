<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuestAssignment extends Model
{
    protected $fillable = [
        'quest_id', 'user_id', 'role', 'status',
        'board_alias', 'submitted_at', 'approved_at', 'xp_awarded',
    ];
    protected $casts = [
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function quest() { return $this->belongsTo(Quest::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function logs() { return $this->hasMany(QuestLog::class); }
    public function summary() { return $this->hasOne(QuestSummary::class); }
    public function proofs() { return $this->hasMany(QuestProof::class); }
    public function treasury() { return $this->hasOne(GuildTreasury::class); }
}
