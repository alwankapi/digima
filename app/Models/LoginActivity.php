<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'user_name', 'role', 'campuses', 'successful', 'logged_in_at', 'event'])]
class LoginActivity extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['campuses' => 'array', 'successful' => 'boolean', 'logged_in_at' => 'datetime'];
    }
}
