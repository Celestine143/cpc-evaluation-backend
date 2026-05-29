<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable {
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name', 'id_number', 'course', 'year_level', 'section', 'course','password', 'role',
    ];

    protected $hidden = ['password', 'remember_token'];
}