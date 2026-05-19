<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class BoardIgnore extends Model
{
    public $timestamps = false;
    const CREATED_AT   = 'created_at';
    protected $fillable = ['user_id', 'quest_id'];
}
