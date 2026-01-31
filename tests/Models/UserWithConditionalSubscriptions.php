<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UserWithConditionalSubscriptions extends User
{
    protected $table = 'users';

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'user_id');
    }

    protected function deletionDependencies(): array
    {
        return [
            'posts' => [
                'condition' => fn ($query) => $query->where('published', true),
                'message' => 'Has published posts',
            ],
            'subscriptions' => [
                'condition' => fn ($query) => $query->where('status', 'active'),
                'message' => 'Has active subscriptions',
            ],
        ];
    }
}
