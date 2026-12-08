<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Authorization\DefaultPermissionResolver;
use Moox\Core\Contracts\PermissionResolver;

function makeBindingAuthUser(): Authenticatable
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

function makeEnforcingResolver(bool $allows): PermissionResolver
{
    return new class($allows) implements PermissionResolver
    {
        public function __construct(private bool $allows)
        {
        }

        public function enforces(): bool
        {
            return true;
        }

        public function allows(Authenticatable $user, string $permission): bool
        {
            return $this->allows;
        }
    };
}

beforeEach(function (): void {
    Container::setInstance(new Container);
});

afterEach(function (): void {
    Container::setInstance(null);
});

it('uses DefaultPermissionResolver when nothing else is bound (Core singletonIf)', function (): void {
    app()->singletonIf(
        PermissionResolver::class,
        DefaultPermissionResolver::class,
    );

    $resolver = app(PermissionResolver::class);

    expect($resolver)->toBeInstanceOf(DefaultPermissionResolver::class)
        ->and($resolver->enforces())->toBeFalse()
        ->and($resolver->allows(makeBindingAuthUser(), 'ViewAny:Media'))->toBeTrue();
});

it('keeps an already-bound resolver when Core registers singletonIf afterwards', function (): void {
    $custom = makeEnforcingResolver(false);

    app()->singleton(PermissionResolver::class, fn (): PermissionResolver => $custom);
    app()->singletonIf(
        PermissionResolver::class,
        DefaultPermissionResolver::class,
    );

    expect(app(PermissionResolver::class))->toBe($custom)
        ->and(app(PermissionResolver::class)->enforces())->toBeTrue()
        ->and(app(PermissionResolver::class)->allows(makeBindingAuthUser(), 'ViewAny:Media'))->toBeFalse();
});

it('lets a later singleton override Core singletonIf (permission package order)', function (): void {
    app()->singletonIf(
        PermissionResolver::class,
        DefaultPermissionResolver::class,
    );

    $custom = makeEnforcingResolver(true);

    app()->singleton(PermissionResolver::class, fn (): PermissionResolver => $custom);

    expect(app(PermissionResolver::class))->toBe($custom)
        ->and(app(PermissionResolver::class)->enforces())->toBeTrue()
        ->and(app(PermissionResolver::class)->allows(makeBindingAuthUser(), 'ViewAny:Media'))->toBeTrue();
});

it('allows a custom PermissionResolver to be registered', function (): void {
    $custom = makeEnforcingResolver(false);

    app()->instance(PermissionResolver::class, $custom);

    expect(app(PermissionResolver::class)->allows(makeBindingAuthUser(), 'Delete:Invoice'))->toBeFalse();
});
