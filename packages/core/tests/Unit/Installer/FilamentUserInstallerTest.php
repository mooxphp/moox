<?php

declare(strict_types=1);

use Moox\Core\Installer\Installers\FilamentUserInstaller;

it('runs after plugins and before permission-shield by priority', function (): void {
    $installer = new FilamentUserInstaller;

    expect($installer->getType())->toBe('filament-user')
        ->and($installer->getPriority())->toBe(105)
        ->and($installer->hasItemSelection())->toBeFalse()
        ->and($installer->checkExists('moox/core', []))->toBeFalse();
});
