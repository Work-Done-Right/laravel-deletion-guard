<?php

use WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException;
use WorkDoneRight\DeletionGuard\Tests\Models\Comment;
use WorkDoneRight\DeletionGuard\Tests\Models\Post;
use WorkDoneRight\DeletionGuard\Tests\Models\User;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithDocblockMultiple;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithDocblockPosts;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithDocblockPostsCustomMessage;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithNoDocblock;

beforeEach(function () {
    config(['deletion-guard.mode' => 'docblock']);
    config(['deletion-guard.include_count' => true]);
});

test('docblock mode discovers relations with @deleteBlocker', function () {
    $user = UserWithDocblockPosts::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    expect(fn () => $user->delete())
        ->toThrow(DeletionBlockedException::class);
});

test('docblock mode ignores relations without @deleteBlocker', function () {
    $user = UserWithNoDocblock::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    $user->delete();

    expect(UserWithNoDocblock::count())->toBe(0);
});

test('docblock mode uses @deleteMessage for custom messages', function () {
    $user = UserWithDocblockPostsCustomMessage::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toContain('Cannot delete user with existing posts');
    }
});

test('docblock mode generates friendly message without @deleteMessage', function () {
    $user = UserWithDocblockPosts::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toContain('related posts');
    }
});

test('docblock mode works with multiple relations', function () {
    $user = UserWithDocblockMultiple::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);
    Comment::create(['user_id' => $user->id, 'body' => 'Test Comment']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors)->toHaveCount(2);
        expect($errors[0])->toContain('posts');
        expect($errors[1])->toContain('User has comments that must be removed first');
    }
});

test('docblock mode includes counts in messages', function () {
    $user = UserWithDocblockPosts::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 2']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toContain('2 records');
    }
});
test('docblock mode supports cascade delete', function () {
    $user = \WorkDoneRight\DeletionGuard\Tests\Models\UserWithDocblockCascade::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 2']);

    expect(Post::count())->toBe(2);

    $user->delete();

    expect(Post::count())->toBe(0);
});

test('docblock mode supports withTrashed', function () {
    $user = \WorkDoneRight\DeletionGuard\Tests\Models\UserWithDocblockWithTrashed::create(['name' => 'John', 'email' => 'john@example.com']);
    $post = Post::create(['user_id' => $user->id, 'title' => 'Post 1']);

    // Soft delete the post
    $post->delete();
    expect(Post::count())->toBe(0);

    // User deletion should still be blocked because of trashed post
    expect(fn () => $user->delete())
        ->toThrow(\WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException::class);
});

test('docblock mode supports noCount annotation', function () {
    $user = \WorkDoneRight\DeletionGuard\Tests\Models\UserWithDocblockNoCount::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);

    try {
        $user->delete();
    } catch (\WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toBe('Cannot delete with posts');
        expect($errors[0])->not->toContain('record');
    }
});
