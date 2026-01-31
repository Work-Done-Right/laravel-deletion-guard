<?php

namespace WorkDoneRight\DeletionGuard\Tests\Models;

class UserWithCascade extends User
{
    protected $table = 'users';

    protected function deletionDependencies(): array
    {
        return [
            'posts' => [
                'cascade' => true,
            ],
        ];
    }
}
