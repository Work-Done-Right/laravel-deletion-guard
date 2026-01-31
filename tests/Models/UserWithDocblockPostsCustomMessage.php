<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithDocblockPostsCustomMessage extends User
{
    protected $table = 'users';

    /**
     * @deleteBlocker
     *
     * @deleteMessage Cannot delete user with existing posts
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }
}
