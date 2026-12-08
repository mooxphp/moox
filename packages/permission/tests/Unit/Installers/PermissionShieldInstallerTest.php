<?php

declare(strict_types=1);

use Moox\Permission\Installers\PermissionInstaller;
use Moox\Permission\Installers\PermissionShieldInstaller;

it('registers shield bootstrap after permission setup and filament-user', function (): void {
    $setup = new PermissionInstaller;
    $shield = new PermissionShieldInstaller;

    expect($setup->getType())->toBe('permission-setup')
        ->and($shield->getType())->toBe('permission-shield')
        ->and($shield->getPriority())->toBeGreaterThan($setup->getPriority())
        ->and($shield->getPriority())->toBeGreaterThanOrEqual(110)
        ->and($shield->hasItemSelection())->toBeFalse()
        ->and($shield->checkExists('moox/permission', []))->toBeFalse();
});
