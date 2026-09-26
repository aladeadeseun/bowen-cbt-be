<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminActivityLog extends Model
{
    //
    protected $fillable = [
        "admin_id", "method", "url", "route_name", "payload", 
        "ip_address", "created_at", "updated_at", "user_agent", "action"
    ];
}
