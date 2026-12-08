<?php

declare(strict_types=1);

use Moox\Core\Installer\Support\ArtisanSubprocess;

it('builds artisan subprocess argv with boolean and value flags', function (): void {
    $argv = ArtisanSubprocess::buildCommand(
        'shield:generate',
        [
            '--all' => true,
            '--option' => 'permissions',
            '--panel' => 'admin',
            '--no-interaction' => true,
            '--skip' => false,
        ],
        '/app/artisan',
    );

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
