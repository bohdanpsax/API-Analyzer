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
        'rewrite_progress',
        'rewrite_status_message',
    ];

    protected $casts = [
        'scores' => 'array',
    ];
}