<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Authorization\DefaultPermissionResolver;

it('always allows permission checks', function (): void {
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

    $resolver = new DefaultPermissionResolver;

    expect($resolver->enforces())->toBeFalse()
        ->and($resolver->allows($user, 'ViewAny:Media'))->toBeTrue()
        ->and($resolver->allows($user, 'Delete:Invoice'))->toBeTrue();
});
