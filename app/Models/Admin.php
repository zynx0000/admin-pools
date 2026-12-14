<?php

namespace App\Models;

use App\Enums\AdminRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['login', 'name', 'role', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['role' => AdminRole::class, 'password' => 'hashed']; }
}
