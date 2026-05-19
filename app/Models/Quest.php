<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Quest extends Model
{
    protected $fillable = [
        'creator_id', 'category_id', 'title', 'description',
        'rank', 'base_xp', 'type', 'board_type', 'status', 'requires_proof',
        'deadline', 'pinned_until', 'party_id', 'latitude', 'longitude',
    ];
    protected $casts = [
        'requires_proof' => 'boolean',
        'deadline'       => 'datetime',
        'pinned_until'   => 'datetime',
    ];

    public function creator() { return $this->belongsTo(User::class, 'creator_id'); }
    public function category() { return $this->belongsTo(QuestCategory::class, 'category_id'); }
    public function party() { return $this->belongsTo(Party::class); }
    public function subtasks() { return $this->hasMany(Subtask::class)->orderBy('order'); }
    public function assignments() { return $this->hasMany(QuestAssignment::class); }
    public function activeAssignment(int $userId) {
        return $this->assignments()->where('user_id', $userId)->whereIn('status', ['active','submitted'])->first();
    }
}
