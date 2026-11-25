<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    //
    protected $fillable = [
        'content', 'user_id',
    ];

    public $timestamps = false;
}
