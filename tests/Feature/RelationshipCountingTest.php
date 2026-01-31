<?php

use WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException;
use WorkDoneRight\DeletionGuard\Tests\Models\Comment;
use WorkDoneRight\DeletionGuard\Tests\Models\Post;
use WorkDoneRight\DeletionGuard\Tests\Models\User;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithCountDisabled;
use WorkDoneRight\DeletionGuard\Tests\Models\UserWithCountPlaceholder;

beforeEach(function () {
    config(['deletion-guard.mode' => 'explicit']);
});

test('error messages include record count by default', function () {
    config(['deletion-guard.include_count' => true]);

    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 2']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 3']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toContain('3 records');
    }
});

test('count uses singular form for single record', function () {
    config(['deletion-guard.include_count' => true]);

    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toContain('1 record');
    }
});

test('count can be disabled globally', function () {
    config(['deletion-guard.include_count' => false]);

    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->not->toContain('record');
        expect($errors[0])->toBe('Cannot delete due to related posts.');
    }
});

test('count can be disabled per relation', function () {
    config(['deletion-guard.include_count' => true]);

    $user = UserWithCountDisabled::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toBe('Cannot delete with posts');
        expect($errors[0])->not->toContain('record');
    }
});

test('count placeholder can be used in custom messages', function () {
    config(['deletion-guard.include_count' => true]);

    $user = UserWithCountPlaceholder::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 2']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toBe('User has 2 active posts');
    }
});

test('blocker array includes count field', function () {
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 2']);

    $blockers = $user->deletionBlockers();

    expect($blockers[0])->toHaveKey('count');
    expect($blockers[0]['count'])->toBe(2);
});

test('multiple relations show different counts', function () {
    config(['deletion-guard.include_count' => true]);

    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Post 1']);
    Comment::create(['user_id' => $user->id, 'body' => 'Comment 1']);
    Comment::create(['user_id' => $user->id, 'body' => 'Comment 2']);
    Comment::create(['user_id' => $user->id, 'body' => 'Comment 3']);

    try {
        $user->delete();
    } catch (DeletionBlockedException $e) {
        $errors = $e->errors()['delete'];
        expect($errors[0])->toContain('1 record');
        expect($errors[1])->toContain('3 records');
    }
});
