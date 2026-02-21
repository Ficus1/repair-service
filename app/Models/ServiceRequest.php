<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ServiceRequest extends Model
{
    use HasFactory;
    protected $table = 'requests';

    protected $fillable = [
        'clientName', 'phone', 'address', 'problemText',
        'status', 'assignedTo',
    ];

    public function master()
    {
        return $this->belongsTo(User::class, 'assignedTo');
    }

    public function logs()
    {
        return $this->hasMany(RequestLog::class, 'request_id');
    }
}
