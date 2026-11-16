<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $primaryKey = 'notification_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'request_id', 'recipient_contact', 'message', 'notification_type', 'is_read',
    ];
}