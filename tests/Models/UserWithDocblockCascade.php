<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithDocblockCascade extends User
{
    protected $table = 'users';

    /**
     * @deleteBlocker
     *
     * @cascade
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }
}
