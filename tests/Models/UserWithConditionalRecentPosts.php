<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithConditionalRecentPosts extends User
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
                'condition' => fn ($query) => $query
                    ->where('published', true)
                    ->where('created_at', '>', now()->subDays(30)),
                'message' => 'Has recent published posts',
            ],
        ];
    }
}
