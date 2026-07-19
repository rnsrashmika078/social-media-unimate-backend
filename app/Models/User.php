<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $fillable = [
        'firstname',
        'lastname',
        'username',
        'email',
        'password',
        'dp',
        'email_verified_at',
        'email_verified',
        'mobile'
    ];
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'email_verified' => 'boolean'
        ];
    }
    public function posts()
    {
        return $this->hasMany(Post::class);
    }
    public function likedPosts()
    {
        return $this->belongsToMany(Post::class, 'post_likes');
    }
    public function comments()
    {
        return $this->hasMany(PostComments::class);
    }
    public function sentFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'sender_id');
    }
    public function receivedFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'receiver_id');
    }
    public function notificationsAsReceiver()
    {
        return $this->hasMany(AppNotification::class, 'receiver_id');
    }
    public function notificationsAsSender()
    {
        return $this->hasMany(AppNotification::class, 'sender_id');
    }
}
