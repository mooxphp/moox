<?php

declare(strict_types=1);

namespace Moox\Permission\Installers;

use Filament\Facades\Filament;
use Moox\Core\Installer\AbstractAssetInstaller;
use Moox\Core\Installer\Support\ArtisanSubprocess;

use function Moox\Prompts\confirm;
use function Moox\Prompts\error;
use function Moox\Prompts\note;
use function Moox\Prompts\select;

/**
 * Post-plugin Shield bootstrap: DB permissions only + required super_admin.
 *
 * Filament users are created by Core's FilamentUserInstaller (priority 105).
 * Artisan steps use a fresh PHP subprocess so panel provider file changes
 * from this install run are loaded. Does not generate policy files.
 */
class PermissionShieldInstaller extends AbstractAssetInstaller
{
    public function getType(): string
    {
        return 'permission-shield';
    }

    public function getLabel(): string
    {
        return 'Permission Shield (permissions DB + super_admin)';
    }

    protected function getDefaultConfig(): array
    {
        $config = parent::getDefaultConfig();
        // After filament-user (105) and plugins (100).
        $config['priority'] = 110;

        return $config;
    }

    public function hasItemSelection(): bool
    {
        return false;
    }

    public function checkExists(string $packageName, array $items): bool
    {
        return false;
    }

    public function install(array $assets): bool
    {
        try {
            if (! class_exists(Filament::class)) {
                error('⚠️ Filament is required for Permission Shield setup.');

                return false;
            }

            $panelId = $this->selectPanelId();

            if ($panelId === null) {
                note('ℹ️ No Filament panel available, skipping Shield bootstrap.');

                return true;
            }

            note("Using Filament panel [{$panelId}].");

            if (confirm(
                label: 'Generate Shield permissions in the database only? (no policy files)',
                default: true,
            )) {
                note('🔐 Running shield:generate --all --option=permissions (fresh process)…');
                $exitCode = ArtisanSubprocess::run('shield:generate', [
                    '--all' => true,
                    '--option' => 'permissions',
                    '--panel' => $panelId,
                    '--no-interaction' => true,
                ]);

                if ($exitCode !== 0) {
                    error('⚠️ shield:generate failed. You can re-run: php artisan shield:generate --all --option=permissions --panel='.$panelId);

                    return false;
                }

                note('✅ Shield permissions written to the database (no policy files).');
            }

            // Required: without super_admin, ScopePolicy / Shield admin access stay locked out.
            note('🛡️ Running shield:super-admin (required, fresh process)…');
            $exitCode = ArtisanSubprocess::run('shield:super-admin', [
                '--panel' => $panelId,
            ]);

            if ($exitCode !== 0) {
                error('⚠️ shield:super-admin failed. You can re-run: php artisan shield:super-admin --panel='.$panelId);

                return false;
            }

            note('✅ Super admin role assigned.');

            return true;
        } catch (\Throwable $e) {
            error('⚠️ Permission Shield setup failed: '.$e->getMessage());

            return false;
        }
    }

    protected function selectPanelId(): ?string
    {
        $panels = collect(Filament::getPanels())->keys()->all();

        if ($panels === []) {
            return null;
        }

        if (count($panels) === 1) {
            return $panels[0];
        }

        $default = in_array('admin', $panels, true) ? 'admin' : $panels[0];

        return select(
            label: 'Which Filament panel should Shield use?',
            options: $panels,
            default: $default,
        );
    }
}
