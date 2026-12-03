<?php

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

it('view-bkash-admin does not require an is_admin column', function () {
    // A project whose users table has NO is_admin column/feature.
    expect(Schema::hasColumn('users', 'is_admin'))->toBeFalse();

    // Simulate an authenticated user object with no is_admin attribute.
    $user = new class
    {
        public string $name = 'Member';

        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): int
        {
            return 1;
        }

        public function getAuthPassword(): string
        {
            return 'x';
        }

        public function getRememberToken(): ?string
        {
            return null;
        }

        public function setRememberToken($value): void {}

        public function getRememberTokenName(): ?string
        {
            return null;
        }
    };

    // No exception, and any authenticated user passes when no
    // is_admin flag / canAccessBkashAdmin() exists in the project.
    expect(Gate::forUser($user)->allows('view-bkash-admin'))->toBeTrue();
});

it('respects is_admin when the project has it', function () {
    $user = new class
    {
        public bool $is_admin = false;
    };

    expect(Gate::forUser($user)->allows('view-bkash-admin'))->toBeFalse();

    $user->is_admin = true;
    expect(Gate::forUser($user)->allows('view-bkash-admin'))->toBeTrue();
});

it('app can re-define view-bkash-admin to restrict access', function () {
    Gate::define('view-bkash-admin', fn () => false);

    $user = new class
    {
        public bool $is_admin = true;
    };

    expect(Gate::forUser($user)->allows('view-bkash-admin'))->toBeFalse();
});
