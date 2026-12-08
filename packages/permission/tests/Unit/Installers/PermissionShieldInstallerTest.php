<?php

declare(strict_types=1);

use Moox\Permission\Installers\PermissionInstaller;
use Moox\Permission\Installers\PermissionShieldInstaller;

it('registers shield bootstrap after permission setup', function (): void {
    $setup = new PermissionInstaller;
    $shield = new PermissionShieldInstaller;

    expect($setup->getType())->toBe('permission-setup')
        ->and($shield->getType())->toBe('permission-shield')
        ->and($shield->getPriority())->toBeGreaterThan($setup->getPriority())
        ->and($shield->getPriority())->toBeGreaterThanOrEqual(110)
        ->and($shield->hasItemSelection())->toBeFalse()
        ->and($shield->checkExists('moox/permission', []))->toBeFalse();
});

it('builds a fresh artisan subprocess command with flags', function (): void {
    $shield = new class extends PermissionShieldInstaller
    {
        protected function artisanPath(): string
        {
            return '/app/artisan';
        }
    };

    $argv = $shield->buildArtisanSubprocessCommand('shield:generate', [
        '--all' => true,
        '--option' => 'permissions',
        '--panel' => 'admin',
        '--no-interaction' => true,
        '--skip' => false,
    ]);

    expect($argv)->toBe([
        PHP_BINARY,
        '/app/artisan',
        'shield:generate',
        '--all',
        '--option=permissions',
        '--panel=admin',
        '--no-interaction',
    ]);
});
