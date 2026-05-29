<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

class Instructor extends Model

{
    use HasFactory;
    use HasApiTokens, Notifiable;
    
    // Ensure this matches your table name exactly
    protected $table = 'instructors'; 
    
  
     protected $fillable = [
        'name',
        'password',
        'subject',
        'course',
        'id_number',
        'is_hidden',
    ];
    protected $hidden = ['password'];
}