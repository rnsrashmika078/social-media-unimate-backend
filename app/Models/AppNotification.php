<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $fillable = [
        'sender_id',
        'receiver_id',
        'type',
        'message',
        // 'from',
        // 'to',
        // 'type',
        // 'task'
    ];

    public function userAsReceiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
    public function userAsSender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
