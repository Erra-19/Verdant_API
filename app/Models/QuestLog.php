<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuestLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['quest_assignment_id', 'log_type', 'payload', 'recorded_at'];
    protected $casts = ['payload' => 'array', 'recorded_at' => 'datetime'];

    public function assignment() { return $this->belongsTo(QuestAssignment::class, 'quest_assignment_id'); }
}
