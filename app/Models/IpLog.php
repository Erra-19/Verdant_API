<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class IpLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['hashed_ip', 'action', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];
}
