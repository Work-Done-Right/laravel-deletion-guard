<?php

use WorkDoneRight\DeletionGuard\Tests\Models\Post;
use WorkDoneRight\DeletionGuard\Tests\Models\User;

beforeEach(function () {
    config(['deletion-guard.mode' => 'explicit']);
});

test('force delete bypasses guards when enabled in config', function () {
    config(['deletion-guard.allow_force_delete' => true]);

    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    // Force delete should bypass guard even with dependencies
    $user->forceDelete();

    expect(User::withTrashed()->count())->toBe(0);
});

test('force delete respects guards when disabled in config', function () {
    config(['deletion-guard.allow_force_delete' => false]);

    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    expect(fn () => $user->forceDelete())
        ->toThrow(\WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException::class);
});

test('force delete works with soft deleted models', function () {
    config(['deletion-guard.allow_force_delete' => true]);

    // Create user without dependencies first to allow soft delete
    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);

    // Soft delete first (no dependencies yet, so this works)
    $user->delete();
    expect(User::count())->toBe(0);
    expect(User::withTrashed()->count())->toBe(1);

    // Now add a post dependency
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    // Force delete should work even with dependencies
    $trashedUser = User::withTrashed()->find($user->id);
    $trashedUser->forceDelete();

    expect(User::withTrashed()->count())->toBe(0);
});

test('regular delete still blocked even with force delete enabled', function () {
    config(['deletion-guard.allow_force_delete' => true]);

    $user = User::create(['name' => 'John', 'email' => 'john@example.com']);
    Post::create(['user_id' => $user->id, 'title' => 'Test Post']);

    // Regular delete should still be blocked
    expect(fn () => $user->delete())
        ->toThrow(\WorkDoneRight\DeletionGuard\Exceptions\DeletionBlockedException::class);
});
