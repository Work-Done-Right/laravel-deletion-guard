<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithMixedCascadeAndBlocking extends User
{
    protected $table = 'users';

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    protected function deletionDependencies(): array
    {
        return [
            'posts' => ['cascade' => true],
            'comments' => [
                'message' => 'Cannot delete with comments',
            ],
        ];
    }
}
