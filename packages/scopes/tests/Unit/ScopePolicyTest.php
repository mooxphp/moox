<?php

declare(strict_types=1);

use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Moox\Core\Contracts\PermissionResolver;
use Moox\Scopes\Policies\ScopePolicy;

beforeEach(function (): void {
    $app = new Container;
    Container::setInstance($app);
    $app->instance('config', new ConfigRepository([
        'filament-shield' => [
            'super_admin' => [
                'name' => 'super_admin',
            ],
        ],
    ]));
});

afterEach(function (): void {
    Container::setInstance(null);
});

function makeScopeAuthUser(array $roleNames = [], bool $isAdmin = false): Authenticatable
{
    return new class($roleNames, $isAdmin) implements Authenticatable
    {
        public function __construct(
            private array $roleNames,
            private bool $isAdmin,
        ) {
        }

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

        public function hasRole($roles, ?string $guard = null): bool
        {
            return $this->isAdmin;
        }

        public function getRoleNames(): Collection
        {
            return collect($this->roleNames);
        }
    };
}

it('allows authenticated users when the permission resolver does not enforce', function (): void {
    $policy = new class extends ScopePolicy
    {
        protected function permissionResolverEnforces(): bool
        {
            return false;
        }
    };

    $user = makeScopeAuthUser();

    expect($policy->viewAny($user))->toBeTrue()
        ->and($policy->create($user))->toBeTrue();
});

it('denies users without roles when the resolver enforces', function (): void {
    $policy = new class extends ScopePolicy
    {
        protected function permissionResolverEnforces(): bool
        {
            return true;
        }
    };

    $user = makeScopeAuthUser([]);

    expect($policy->viewAny($user))->toBeFalse()
        ->and($policy->create($user))->toBeFalse();
});

it('denies non-admin users that already have roles', function (): void {
    $policy = new class extends ScopePolicy
    {
        protected function permissionResolverEnforces(): bool
        {
            return true;
        }

        protected function isShieldAdmin(Authenticatable $user): bool
        {
            return false;
        }
    };

    $user = makeScopeAuthUser(['editor']);
    $record = new class extends Model
    {
    };

    expect($policy->viewAny($user))->toBeFalse()
        ->and($policy->update($user, $record))->toBeFalse()
        ->and($policy->delete($user, $record))->toBeFalse();
});

it('allows shield admins when roles are in use', function (): void {
    $policy = new class extends ScopePolicy
    {
        protected function permissionResolverEnforces(): bool
        {
            return true;
        }

        protected function isShieldAdmin(Authenticatable $user): bool
        {
            return true;
        }
    };

    $user = makeScopeAuthUser(['super_admin'], true);

    expect($policy->viewAny($user))->toBeTrue()
        ->and($policy->create($user))->toBeTrue();
});

it('uses the bound PermissionResolver enforces() flag', function (): void {
    $resolver = new class implements PermissionResolver
    {
        public function enforces(): bool
        {
            return false;
        }

        public function allows(Authenticatable $user, string $permission): bool
        {
            return false;
        }
    };

    app()->instance(PermissionResolver::class, $resolver);

    $policy = new ScopePolicy;
    $user = makeScopeAuthUser(['editor']);

    expect($policy->viewAny($user))->toBeTrue();
});
