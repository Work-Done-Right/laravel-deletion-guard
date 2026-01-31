<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithDocblockWithTrashed extends User
{
    protected $table = 'users';

    /**
     * @deleteBlocker
     *
     * @withTrashed
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }
}
