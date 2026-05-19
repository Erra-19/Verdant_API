<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'username', 'email', 'password',
        'avatar_url', 'class_id',
        'level', 'xp_total', 'xp_current', 'gold',
        'streak_current', 'streak_best', 'last_active_date',
        'profile_visibility', 'store_gps_server',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'last_active_date' => 'date',
        'store_gps_server' => 'boolean',
    ];

    public function characterClass() { return $this->belongsTo(CharacterClass::class, 'class_id'); }
    public function stats() { return $this->hasOne(UserStat::class); }
    public function achievements() { return $this->belongsToMany(Achievement::class, 'user_achievements')->withPivot('earned_at'); }
    public function xpTransactions() { return $this->hasMany(XpTransaction::class); }
    public function createdQuests() { return $this->hasMany(Quest::class, 'creator_id'); }
    public function questAssignments() { return $this->hasMany(QuestAssignment::class); }
    public function ledParties() { return $this->hasMany(Party::class, 'leader_id'); }
    public function partyMemberships() { return $this->hasMany(PartyMember::class); }
    public function activeParty() {
        return $this->partyMemberships()->where('status', 'active')->with('party')->first()?->party;
    }
}
