<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = [
        'teacher_id',
        'evaluator_id',
        'evaluator_name',
        'type',
        'rating',
        'average_score',
        'comments',
        'respect',
        'communication',
        'leadership',
        'clarity',
        'participation',
        'feedback',
        'motivation',
    ];
}