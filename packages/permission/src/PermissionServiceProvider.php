<?php

declare(strict_types=1);

namespace Moox\Permission;

use Moox\Core\Contracts\PermissionResolver;
use Moox\Core\Installer\Contracts\AssetInstallerInterface;
use Moox\Core\MooxServiceProvider;
use Moox\Permission\Authorization\SpatiePermissionResolver;
use Moox\Permission\Installers\PermissionInstaller;
use Moox\Permission\Installers\PermissionShieldInstaller;
use Spatie\LaravelPackageTools\Package;

class PermissionServiceProvider extends MooxServiceProvider
{
    public function packageRegistered(): void
    {
        // Overrides Core's singletonIf(DefaultPermissionResolver) when this package is installed.
        $this->app->singleton(
            PermissionResolver::class,
            SpatiePermissionResolver::class,
        );
    }

    public function configureMoox(Package $package): void
    {
        $package->name('moox-permission');
    }

    /**
     * @return array<AssetInstallerInterface>
     */
    public function getCustomInstallers(): array
    {
        return [
            new PermissionInstaller,
            new PermissionShieldInstaller,
        ];
    }

    public function getCustomInstallAssets(): array
    {
        return [
            [
                'type' => 'permission-setup',
                'data' => [
                    'shield-setup',
                ],
            ],
            [
                'type' => 'permission-shield',
                'data' => [
                    'shield-bootstrap',
                ],
            ],
        ];
    }
}
