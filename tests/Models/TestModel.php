<?php

namespace EntitiesMemo\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use EntitiesMemo\Traits\HasMemos;

class TestModel extends Model
{
    use HasMemos;

    protected $fillable = ['name'];
}
