<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithNoDocblock extends User
{
    protected $table = 'users';

    // No @deleteBlocker annotation
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }
}
