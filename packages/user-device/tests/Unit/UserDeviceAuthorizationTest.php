<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Moox\Core\Authorization\DefaultPermissionResolver;
use Moox\Core\Contracts\PermissionResolver;
use Moox\UserDevice\Support\UserDeviceAuthorization;

function makeDeviceAuthUser(int $id = 1): Authenticatable
{
    return new class($id) implements Authenticatable
    {
        public function __construct(private int $id)
        {
        }

        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): mixed
        {
            return $this->id;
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

it('allows ViewAll when the default resolver is bound (no permission package)', function (): void {
    app()->instance(PermissionResolver::class, new DefaultPermissionResolver);

    expect(UserDeviceAuthorization::canViewAll(makeDeviceAuthUser()))->toBeTrue()
        ->and(UserDeviceAuthorization::permissionSystemAvailable())->toBeFalse();
});

it('grants ViewAll when the resolver enforces and allows', function (): void {
    $resolver = new class implements PermissionResolver
    {
        public function enforces(): bool
        {
            return true;
        }

        public function allows(Authenticatable $user, string $permission): bool
        {
            return $permission === UserDeviceAuthorization::VIEW_ALL;
        }
    };

    app()->instance(PermissionResolver::class, $resolver);

    expect(UserDeviceAuthorization::canViewAll(makeDeviceAuthUser()))->toBeTrue();
});

it('matches ownership by user_id and user_type', function (): void {
    $user = makeDeviceAuthUser(7);
    $own = new class extends Model
    {
        protected $guarded = [];
    };
    $own->forceFill([
        'user_id' => 7,
        'user_type' => $user::class,
    ]);

    $other = new class extends Model
    {
        protected $guarded = [];
    };
    $other->forceFill([
        'user_id' => 8,
        'user_type' => $user::class,
    ]);

    expect(UserDeviceAuthorization::ownsRecord($user, $own))->toBeTrue()
        ->and(UserDeviceAuthorization::ownsRecord($user, $other))->toBeFalse();
});
