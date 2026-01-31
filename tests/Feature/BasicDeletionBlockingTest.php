<?php

use WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException;
use WorkDoneRight\DeletionGuard\Tests\Models\Comment;
use WorkDoneRight\DeletionGuard\Tests\Models\Post;
use WorkDoneRight\DeletionGuard\Tests\Models\User;

beforeEach(function () {
    config(['deletion-guard.mode' => 'explicit']);
    config(['deletion-guard.include_count' => true]);
});

test('user can be deleted when no dependencies exist', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);

    $user->delete();

    expect(User::count())->toBe(0);
});

test('deletion is blocked when dependencies exist', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    expect(fn () => $user->delete())
        ->toThrow(DeletionBlockedException::class);

    expect(User::count())->toBe(1);
});

test('deletion is blocked with multiple dependencies', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);
    Comment::create(['user_id' => $user->id, 'body' => 'Test Comment']);

    expect(fn () => $user->delete())
        ->toThrow(DeletionBlockedException::class);
});

test('exception contains error messages for all blockers', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);
    Comment::create(['user_id' => $user->id, 'body' => 'Test Comment']);

    try {
        $user->delete();
        expect(false)->toBeTrue('Exception should have been thrown');
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors)->toHaveCount(2);
        expect($errors[0])->toContain('posts');
        expect($errors[1])->toBe('Cannot delete user with comments. (1 record)');
    }
});

test('custom error messages are used', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Comment::create(['user_id' => $user->id, 'body' => 'Test Comment']);

    try {
        $user->delete();
        expect(false)->toBeTrue('Exception should have been thrown');
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toContain('Cannot delete user with comments');
    }
});

test('deletionBlockers method returns array of blockers', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    $blockers = $user->deletionBlockers();

    expect($blockers)->toBeArray();
    expect($blockers)->toHaveCount(1);
    expect($blockers[0])->toHaveKeys(['relation', 'message', 'count']);
    expect($blockers[0]['relation'])->toBe('posts');
    expect($blockers[0]['count'])->toBe(1);
});

test('deletionBlockers returns empty array when no dependencies', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);

    $blockers = $user->deletionBlockers();

    expect($blockers)->toBeArray();
    expect($blockers)->toBeEmpty();
});
