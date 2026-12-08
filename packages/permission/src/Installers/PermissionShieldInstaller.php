<?php

declare(strict_types=1);

namespace Moox\Permission\Installers;

use Filament\Facades\Filament;
use Moox\Core\Installer\AbstractAssetInstaller;
use Symfony\Component\Process\Process;

use function Moox\Prompts\confirm;
use function Moox\Prompts\error;
use function Moox\Prompts\note;
use function Moox\Prompts\select;

/**
 * Post-plugin Shield bootstrap: Filament user, DB permissions only, super_admin.
 *
 * Runs after PluginInstaller. Artisan Shield steps use a fresh PHP subprocess so
 * panel provider file changes from this install run are loaded.
 * Does not generate policy files — Moox packages ship their own policies.
 */
class PermissionShieldInstaller extends AbstractAssetInstaller
{
    public function getType(): string
    {
        return 'permission-shield';
    }

    public function getLabel(): string
    {
        return 'Permission Shield (user + permissions DB + super_admin)';
    }

    protected function getDefaultConfig(): array
    {
        $config = parent::getDefaultConfig();
        // After migrations/config (15) and plugins (100).
        $config['priority'] = 110;

        return $config;
    }

    public function hasItemSelection(): bool
    {
        return false;
    }

    public function checkExists(string $packageName, array $items): bool
    {
        // Always offer — generate/user/super-admin are idempotent-ish and interactive.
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

            if (confirm(label: 'Create a Filament user now? (make:filament-user)', default: true)) {
                note('👤 Running make:filament-user (fresh process)…');
                $exitCode = $this->callArtisanSubprocess('make:filament-user', [
                    '--panel' => $panelId,
                ]);

                if ($exitCode !== 0) {
                    error('⚠️ make:filament-user failed.');

                    return false;
                }
            }

            if (confirm(
                label: 'Generate Shield permissions in the database only? (no policy files)',
                default: true,
            )) {
                note('🔐 Running shield:generate --all --option=permissions (fresh process)…');
                $exitCode = $this->callArtisanSubprocess('shield:generate', [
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
            $exitCode = $this->callArtisanSubprocess('shield:super-admin', [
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

    /**
     * Run artisan in a new PHP process so Disk changes (panel plugins) are booted.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function callArtisanSubprocess(string $command, array $parameters = []): int
    {
        $process = new Process(
            $this->buildArtisanSubprocessCommand($command, $parameters),
            $this->applicationBasePath(),
        );
        $process->setTimeout(null);

        if (Process::isTtySupported()) {
            $process->setTty(true);
        }

        $process->run(function (string $type, string $buffer): void {
            echo $buffer;
        });

        return $process->getExitCode() ?? 1;
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return list<string>
     */
    public function buildArtisanSubprocessCommand(string $command, array $parameters = []): array
    {
        $argv = [
            PHP_BINARY,
            $this->artisanPath(),
            $command,
        ];

        foreach ($parameters as $name => $value) {
            if ($value === false || $value === null) {
                continue;
            }

            if ($value === true) {
                $argv[] = (string) $name;

                continue;
            }

            $argv[] = $name.'='.$value;
        }

        return $argv;
    }

    protected function applicationBasePath(): string
    {
        return base_path();
    }

    protected function artisanPath(): string
    {
        return base_path('artisan');
    }
}
