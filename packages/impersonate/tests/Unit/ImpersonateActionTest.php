<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Contracts\PermissionResolver;
use Moox\Impersonate\Filament\Actions\ImpersonateAction;

function makeImpersonateAuthUser(): Authenticatable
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

it('exposes the ImpersonateAction helper', function (): void {
    expect(class_exists(ImpersonateAction::class))->toBeTrue();
});

it('respects the global switch and allowlisted targets', function (): void {
    $config = [
        'enabled' => true,
        'targets' => ['finance', 'portal'],
    ];

    expect(ImpersonateAction::isEnabled(null, $config))->toBeTrue()
        ->and(ImpersonateAction::isEnabled('finance', $config))->toBeTrue()
        ->and(ImpersonateAction::isEnabled('portal', $config))->toBeTrue()
        ->and(ImpersonateAction::isEnabled('admin', $config))->toBeFalse();

    $config['targets'] = ['finance'];

    expect(ImpersonateAction::isEnabled('portal', $config))->toBeFalse();

    $config['enabled'] = false;

    expect(ImpersonateAction::isEnabled(null, $config))->toBeFalse()
        ->and(ImpersonateAction::isEnabled('finance', $config))->toBeFalse();
});

it('requires a mapped shield permission when permissions.required is true', function (): void {
    $resolver = new class implements PermissionResolver
    {
        public function enforces(): bool
        {
            return true;
        }

        public function allows(Authenticatable $user, string $permission): bool
        {
            return $permission === 'Impersonate:PortalUser';
        }
    };

    app()->instance(PermissionResolver::class, $resolver);

    $user = makeImpersonateAuthUser();

    $config = [
        'enabled' => true,
        'targets' => ['finance', 'portal'],
        'permissions' => [
            'required' => true,
            'targets' => [
                'portal' => 'Impersonate:PortalUser',
                'finance' => 'Impersonate:FinanceUser',
            ],
        ],
    ];

    expect(ImpersonateAction::userMay($user, 'portal', $config))->toBeTrue()
        ->and(ImpersonateAction::userMay($user, 'finance', $config))->toBeFalse()
        ->and(ImpersonateAction::userMay($user, null, $config))->toBeTrue();

    $config['permissions']['required'] = false;

    expect(ImpersonateAction::userMay($user, 'finance', $config))->toBeTrue();
});

it('denies userMay when there is no user or permissions are required without a match', function (): void {
    $resolver = new class implements PermissionResolver
    {
        public function enforces(): bool
        {
            return true;
        }

        public function allows(Authenticatable $user, string $permission): bool
        {
            return false;
        }
    };

    app()->instance(PermissionResolver::class, $resolver);

    $config = [
        'enabled' => true,
        'targets' => ['portal'],
        'permissions' => [
            'required' => true,
            'targets' => [
                'portal' => 'Impersonate:PortalUser',
            ],
        ],
    ];

    expect(ImpersonateAction::userMay(null, 'portal', $config))->toBeFalse()
        ->and(ImpersonateAction::userMay(makeImpersonateAuthUser(), 'portal', $config))->toBeFalse();
});

it('allows when the resolver does not enforce (no permission package)', function (): void {
    $resolver = new class implements PermissionResolver
    {
        public function enforces(): bool
        {
            return false;
        }

        public function allows(Authenticatable $user, string $permission): bool
        {
            return true;
        }
    };

    app()->instance(PermissionResolver::class, $resolver);

    $config = [
        'enabled' => true,
        'targets' => ['portal'],
        'permissions' => [
            'required' => true,
            'targets' => [
                'portal' => 'Impersonate:PortalUser',
            ],
        ],
    ];

    expect(ImpersonateAction::userMay(makeImpersonateAuthUser(), 'portal', $config))->toBeTrue();
});
