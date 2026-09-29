<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolClass extends Model
{
    protected $table = "classes";
    protected $fillable = ["name"];
    use SoftDeletes;
}
