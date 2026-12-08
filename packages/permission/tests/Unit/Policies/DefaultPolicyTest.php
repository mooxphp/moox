<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Authorization\DefaultPermissionResolver;
use Moox\Core\Contracts\PermissionResolver;
use Moox\Permission\Policies\DefaultPolicy;

beforeEach(function (): void {
    Container::setInstance(new Container);
    app()->instance(PermissionResolver::class, new DefaultPermissionResolver);
});

afterEach(function (): void {
    Container::setInstance(null);
});

it('allows legacy permission checks via the resolver without Spatie probes', function (): void {
    $policy = new class extends DefaultPolicy
    {
        public function __construct()
        {
            $this->user = new class implements Authenticatable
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
    };

    expect($policy->view())->toBeTrue()
        ->and($policy->edit())->toBeTrue()
        ->and($policy->create())->toBeTrue();
});

it('still enforces ownership on *Own methods', function (): void {
    $policy = new class extends DefaultPolicy
    {
        public function __construct()
        {
            $this->user = new class implements Authenticatable
            {
                public int $id = 5;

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
    };

    $own = (object) ['user_id' => 5];
    $other = (object) ['user_id' => 9];

    expect($policy->viewOwn($own))->toBeTrue()
        ->and($policy->viewOwn($other))->toBeFalse();
});
