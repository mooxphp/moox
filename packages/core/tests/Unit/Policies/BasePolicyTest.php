<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Authorization\DefaultPermissionResolver;
use Moox\Core\Contracts\PermissionResolver;
use Moox\Core\Policies\BasePolicy;

function makeAuthenticatableUser(): Authenticatable
{
    return new class implements Authenticatable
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
}

function makeBasePolicy(): BasePolicy
{
    return new class extends BasePolicy
    {
        public function check(Authenticatable $user, string $permission): bool
        {
            return $this->allows($user, $permission);
        }
    };
}

beforeEach(function (): void {
    Container::setInstance(new Container);
});

afterEach(function (): void {
    Container::setInstance(null);
});

it('delegates permission checks to the bound PermissionResolver', function (): void {
    $resolver = new class implements PermissionResolver
    {
        public string $lastPermission = '';

        public function enforces(): bool
        {
            return true;
        }

        public function allows(Authenticatable $user, string $permission): bool
        {
            $this->lastPermission = $permission;

            return $permission === 'View:Media';
        }
    };

    app()->instance(PermissionResolver::class, $resolver);

    $policy = makeBasePolicy();
    $user = makeAuthenticatableUser();

    expect($policy->check($user, 'View:Media'))->toBeTrue()
        ->and($resolver->lastPermission)->toBe('View:Media')
        ->and($policy->check($user, 'Delete:Media'))->toBeFalse();
});

it('uses the default resolver when bound', function (): void {
    app()->instance(PermissionResolver::class, new DefaultPermissionResolver);

    $policy = makeBasePolicy();

    expect($policy->check(makeAuthenticatableUser(), 'Create:News'))->toBeTrue()
        ->and($policy->check(makeAuthenticatableUser(), 'ViewAll:User'))->toBeTrue();
});
