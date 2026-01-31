<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithDocblockMultiple extends User
{
    protected $table = 'users';

    /**
     * @deleteBlocker
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }

    /**
     * @deleteBlocker
     *
     * @deleteMessage User has comments that must be removed first
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id');
    }
}
