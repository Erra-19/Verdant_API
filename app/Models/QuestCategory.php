<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QuestCategory extends Model
{
    protected $fillable = ['name', 'icon', 'stat_rewarded'];

    public function quests() { return $this->hasMany(Quest::class, 'category_id'); }
}
