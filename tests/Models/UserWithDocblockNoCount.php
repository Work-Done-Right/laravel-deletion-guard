<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithDocblockNoCount extends User
{
    protected $table = 'users';

    /**
     * @deleteBlocker
     *
     * @noCount
     *
     * @deleteMessage Cannot delete with posts
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }
}
