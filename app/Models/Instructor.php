<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Instructor extends Model
{
    // Ensure this matches your table name exactly
    protected $table = 'instructors'; 
    
    protected $fillable = ['name', 'subject', 'course'];
}