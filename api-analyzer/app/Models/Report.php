<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = [
        'filename',
        'raw_docs',
        'scores',
        'rewritten_docs',
        'status',
    ];

    protected $casts = [
        'scores' => 'array',
    ];
}