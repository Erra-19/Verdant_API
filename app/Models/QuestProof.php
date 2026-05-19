<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuestProof extends Model
{
    protected $fillable = [
        'quest_assignment_id', 'proof_type', 'file_url',
        'text_content', 'stats_snapshot', 'visible_to_poster_until', 'deleted_at',
    ];
    protected $casts = [
        'stats_snapshot' => 'array',
        'visible_to_poster_until' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function assignment() { return $this->belongsTo(QuestAssignment::class, 'quest_assignment_id'); }

    public function scopeVisible($query) {
        return $query->whereNull('deleted_at');
    }
}
