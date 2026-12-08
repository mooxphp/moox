<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Permission\Authorization\SpatiePermissionResolver;

it('asks the gate for the given permission', function (): void {
    $user = new class implements Authenticatable
    {
        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): mixed
        {
            return 1;
        }

        public function getAuthPasswordName(): string
        {
            return 'password';
        }

        public function getAuthPassword(): string
        {
            return '';
        }

        public function getRememberToken(): ?string
        {
            return null;
        }

        public function setRememberToken($value): void
        {
        }

        public function getRememberTokenName(): string
        {
            return 'remember_token';
        }
    };

    $gateForUser = Mockery::mock(Gate::class);
    $gateForUser->shouldReceive('allows')
        ->once()
        ->with('ViewAny:Media')
        ->andReturn(true);

    $gate = Mockery::mock(Gate::class);
    $gate->shouldReceive('forUser')
        ->once()
        ->with($user)
        ->andReturn($gateForUser);

    $resolver = new SpatiePermissionResolver($gate);

    expect($resolver->enforces())->toBeTrue()
        ->and($resolver->allows($user, 'ViewAny:Media'))->toBeTrue();
});

it('returns false when the gate denies the permission', function (): void {
    $user = new class implements Authenticatable
    {
        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): mixed
        {
            return 1;
        }

        public function getAuthPasswordName(): string
        {
            return 'password';
        }

        public function getAuthPassword(): string
        {
            return '';
        }

        public function getRememberToken(): ?string
        {
            return null;
        }

        public function setRememberToken($value): void
        {
        }

        public function getRememberTokenName(): string
        {
            return 'remember_token';
        }
    };

    $gateForUser = Mockery::mock(Gate::class);
    $gateForUser->shouldReceive('allows')
        ->once()
        ->with('Delete:Media')
        ->andReturn(false);

    $gate = Mockery::mock(Gate::class);
    $gate->shouldReceive('forUser')
        ->once()
        ->with($user)
        ->andReturn($gateForUser);

    $resolver = new SpatiePermissionResolver($gate);

    expect($resolver->allows($user, 'Delete:Media'))->toBeFalse();
});

it('does not fall back to allow when the gate throws', function (): void {
    $user = new class implements Authenticatable
    {
        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): mixed
        {
            return 1;
        }

        public function getAuthPasswordName(): string
        {
            return 'password';
        }

        public function getAuthPassword(): string
        {
            return '';
        }

        public function getRememberToken(): ?string
        {
            return null;
        }

        public function setRememberToken($value): void
        {
        }

        public function getRememberTokenName(): string
        {
            return 'remember_token';
        }
    };

    $gateForUser = Mockery::mock(Gate::class);
    $gateForUser->shouldReceive('allows')
        ->once()
        ->with('ViewAny:Media')
        ->andThrow(new RuntimeException('permission backend failed'));

    $gate = Mockery::mock(Gate::class);
    $gate->shouldReceive('forUser')
        ->once()
        ->with($user)
        ->andReturn($gateForUser);

    $resolver = new SpatiePermissionResolver($gate);

    expect(fn () => $resolver->allows($user, 'ViewAny:Media'))
        ->toThrow(RuntimeException::class, 'permission backend failed');
});
