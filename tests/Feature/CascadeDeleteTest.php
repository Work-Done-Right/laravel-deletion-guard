<?php

use WorkDoneRight\DeletionGuard\Tests\Models\Comment;
use WorkDoneRight\DeletionGuard\Tests\Models\Post;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithCascadeMultiple;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithCascadePosts;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithMixedCascadeAndBlocking;

beforeEach(function () {
    config(['deletion-guard.mode' => 'explicit']);
});

test('cascade delete removes related records', function () {
    $user = UserWithCascadePosts::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post 1']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post 2']);

    expect(Post::count())->toBe(2);

    $user->delete();

    expect(UserWithCascadePosts::count())->toBe(0);
    expect(Post::count())->toBe(0);
});

test('cascade delete works with multiple relations', function () {
    $user = UserWithCascadeMultiple::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);
    Comment::create(['user_id' => $user->id, 'body' => 'Test Comment']);

    expect(Post::count())->toBe(1);
    expect(Comment::count())->toBe(1);

    $user->delete();

    expect(UserWithCascadeMultiple::count())->toBe(0);
    expect(Post::count())->toBe(0);
    expect(Comment::count())->toBe(0);
});

test('cascade and blocking can be mixed', function () {
    $user = UserWithMixedCascadeAndBlocking::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);
    Comment::create(['user_id' => $user->id, 'body' => 'Test Comment']);

    expect(fn () => $user->delete())
        ->toThrow(\WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException::class);

    // Posts should not be deleted since deletion was blocked
    expect(Post::count())->toBe(1);
    expect(Comment::count())->toBe(1);
});

test('cascade delete with no related records does not error', function () {
    $user = UserWithCascadePosts::create(['name' => 'John', 'email' => 'john@example.com']);

    $user->delete();

    expect(UserWithCascadePosts::count())->toBe(0);
});
