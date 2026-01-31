<?php

use WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException;
use WorkDoneRight\DeletionGuard\Tests\Models\Post;
use WorkDoneRight\DeletionGuard\Tests\Models\User;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithCascadeAndTrashed;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithTrashedPosts;

beforeEach(function () {
    config(['deletion-guard.mode' => 'explicit']);
});

test('soft deleted relations do not block by default', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    $post = Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    // Soft delete the post
    $post->delete();
    expect(Post::count())->toBe(0);
    expect(Post::withTrashed()->count())->toBe(1);

    // User should be deletable since post is soft deleted
    $user->delete();

    expect(User::count())->toBe(0);
});

test('withTrashed option includes soft deleted records in check', function () {
    $user = UserWithTrashedPosts::create(['name' => 'John', 'email' => 'john@example.com']);
    $post = Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    // Soft delete the post
    $post->delete();
    expect(Post::count())->toBe(0);

    // User deletion should still be blocked
    expect(fn () => $user->delete())
        ->toThrow(DeletionBlockedException::class);
});

test('withTrashed counts include soft deleted records', function () {
    config(['deletion-guard.include_count' => true]);

    $user = UserWithTrashedPosts::create(['name' => 'John', 'email' => 'john@example.com']);

    // Create 2 active posts
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    $post2 = Post::create(['user_id' => $user->id, 'title' => 'Post 2']);

    // Soft delete one
    $post2->delete();

    $blockers = $user->deletionBlockers();

    expect($blockers[0]['count'])->toBe(2);
});

test('without withTrashed only counts active records', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);

    // Create 2 active posts
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    $post2 = Post::create(['user_id' => $user->id, 'title' => 'Post 2']);

    // Soft delete one
    $post2->delete();

    $blockers = $user->deletionBlockers();

    expect($blockers[0]['count'])->toBe(1);
});

test('cascade delete works with withTrashed', function () {
    $user = UserWithCascadeAndTrashed::create(['name' => 'John', 'email' => 'john@example.com']);

    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    $post2 = Post::create(['user_id' => $user->id, 'title' => 'Post 2']);

    // Soft delete one
    $post2->delete();

    expect(Post::count())->toBe(1);
    expect(Post::withTrashed()->count())->toBe(2);

    $user->delete();

    // Both should be deleted (including soft deleted one)
    expect(Post::withTrashed()->count())->toBe(0);
});
