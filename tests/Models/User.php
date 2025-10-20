<?php

namespace EntitiesMemo\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use EntitiesMemo\Traits\HasMemos;

class User extends Model
{
    use HasMemos;

    protected $fillable = ['name', 'email'];
}
