<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CharacterClass extends Model
{
    protected $table = 'classes';
    protected $fillable = ['name', 'description', 'stat_bonuses', 'icon_url'];
    protected $casts = ['stat_bonuses' => 'array'];

    public function users() { return $this->hasMany(User::class, 'class_id'); }
}
