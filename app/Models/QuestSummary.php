<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuestSummary extends Model
{
    protected $fillable = [
        'quest_assignment_id', 'total_steps', 'total_distance_m',
        'total_duration_s', 'elevation_gain_m', 'focus_time_s',
        'xp_earned', 'stat_gains',
    ];
    protected $casts = ['stat_gains' => 'array'];

    public function assignment() { return $this->belongsTo(QuestAssignment::class, 'quest_assignment_id'); }
}
