<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    protected $primaryKey = 'request_id';
    const CREATED_AT = 'submitted_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'resident_id', 'category_id', 'reference_number', 'title',
        'description', 'location', 'contact_number', 'latitude',
        'longitude', 'priority', 'is_offline_sync', 'status',
    ];

    public function resident()
    {
        return $this->belongsTo(User::class, 'resident_id', 'id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function statusHistory()
    {
        return $this->hasMany(StatusHistory::class, 'request_id', 'request_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'request_id', 'request_id');
    }

    public function assignments()
    {
    return $this->hasMany(Assignment::class, 'request_id', 'request_id');
    }
}