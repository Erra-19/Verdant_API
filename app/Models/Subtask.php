<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Subtask extends Model
{
    protected $fillable = ['quest_id', 'title', 'is_completed', 'completed_at', 'order'];
    protected $casts = ['is_completed' => 'boolean', 'completed_at' => 'datetime'];

    public function quest() { return $this->belongsTo(Quest::class); }
}
