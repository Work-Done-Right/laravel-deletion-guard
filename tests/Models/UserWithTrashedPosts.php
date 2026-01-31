<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithTrashedPosts extends User
{
    protected $table = 'users';

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }

    protected function deletionDependencies(): array
    {
        return [
            'posts' => [
                'withTrashed' => true,
                'message' => 'Cannot delete with posts including deleted ones',
            ],
        ];
    }
}
