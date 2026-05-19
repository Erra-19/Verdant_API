<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Party extends Model
{
    protected $fillable = ['name', 'leader_id', 'max_members', 'status'];

    public function leader() { return $this->belongsTo(User::class, 'leader_id'); }
    public function members() { return $this->hasMany(PartyMember::class); }
    public function activeMembers() { return $this->hasMany(PartyMember::class)->where('status', 'active'); }
    public function quests() { return $this->hasMany(Quest::class); }
}
