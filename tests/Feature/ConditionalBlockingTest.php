<?php

use WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException;
use WorkDoneRight\DeletionGuard\Tests\Models\Post;
use WorkDoneRight\DeletionGuard\Tests\Models\Subscription;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithConditionalPosts;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithConditionalRecentPosts;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithConditionalSubscriptions;

beforeEach(function () {
    config(['deletion-guard.mode' => 'explicit']);
});

test('conditional blocking only blocks when condition is met', function () {
    $user = UserWithConditionalPosts::create(['name' => 'John', 'email' => 'john@example.com']);

    // Create unpublished post - should not block
    Post::create(['user_id' => $user->id, 'title' => 'Draft Post', 'published' => false]);

    $user->delete();

    expect(UserWithConditionalPosts::count())->toBe(0);
});

test('conditional blocking blocks when condition matches', function () {
    $user = UserWithConditionalPosts::create(['name' => 'John', 'email' => 'john@example.com']);

    // Create published post - should block
    Post::create(['user_id' => $user->id, 'title' => 'Published Post', 'published' => true]);

    expect(fn () => $user->delete())
        ->toThrow(DeletionBlockedException::class);
});

test('multiple conditions can be used', function () {
    $user = UserWithConditionalSubscriptions::create(['name' => 'John', 'email' => 'john@example.com']);

    // Inactive subscription should not block
    Subscription::create(['user_id' => $user->id, 'status' => 'inactive']);
    // Unpublished post should not block
    Post::create(['user_id' => $user->id, 'title' => 'Draft', 'published' => false]);

    $user->delete();

    expect(UserWithConditionalSubscriptions::count())->toBe(0);
});

test('condition with complex query logic', function () {
    $user = UserWithConditionalRecentPosts::create(['name' => 'John', 'email' => 'john@example.com']);

    // Old published post should not block
    Post::create([
        'user_id' => $user->id,
        'title' => 'Old Post',
        'published' => true,
        'created_at' => now()->subDays(60),
    ]);

    $user->delete();

    expect(UserWithConditionalRecentPosts::count())->toBe(0);
});
