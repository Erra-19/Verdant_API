<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    protected $fillable = ['name', 'description', 'condition_type', 'condition_value', 'icon_url'];
    protected $casts = ['condition_value' => 'array'];

    public function userAchievements() { return $this->hasMany(UserAchievement::class); }
    public function users() { return $this->belongsToMany(User::class, 'user_achievements')->withPivot('earned_at'); }
}
