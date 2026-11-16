<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $primaryKey = 'attachment_id';
    public $timestamps = false;

    protected $fillable = [
        'request_id', 'attachment_type', 'file_name', 'file_path',
    ];
}