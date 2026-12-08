<?php

declare(strict_types=1);

namespace Moox\Core\Installer\Installers;

use Filament\Facades\Filament;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Moox\Core\Installer\AbstractAssetInstaller;
use Moox\Core\Installer\Support\ArtisanSubprocess;

use function Moox\Prompts\confirm;
use function Moox\Prompts\error;
use function Moox\Prompts\note;
use function Moox\Prompts\select;

/**
 * Create a Filament panel user via make:filament-user (fresh Artisan process).
 *
 * Reusable for any Moox install flow that needs a login (e.g. before Shield
 * super_admin). Required when the panel auth model has zero users.
 */
class FilamentUserInstaller extends AbstractAssetInstaller
{
    public function getType(): string
    {
        return 'filament-user';
    }

    public function getLabel(): string
    {
        return 'Filament user (make:filament-user)';
    }

    protected function getDefaultConfig(): array
    {
        $config = parent::getDefaultConfig();
        // After plugins (100), before permission-shield (110).
        $config['priority'] = 105;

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
                error('⚠️ Filament is required to create a panel user.');

                return false;
            }

            $panelId = $this->selectPanelId();

            if ($panelId === null) {
                note('ℹ️ No Filament panel available, skipping user creation.');

                return true;
            }

            $userModel = $this->resolveUserModel($panelId);
            $userCount = $userModel::query()->count();

            note("Using Filament panel [{$panelId}] (auth model: {$userModel}, users: {$userCount}).");

            if ($userCount === 0) {
                note('👤 No users yet — running make:filament-user (required)…');

                return $this->runMakeFilamentUser($panelId);
            }

            if (! confirm(label: 'Create another Filament user? (make:filament-user)', default: false)) {
                note('ℹ️ Skipping Filament user creation.');

                return true;
            }

            return $this->runMakeFilamentUser($panelId);
        } catch (\Throwable $e) {
            error('⚠️ Filament user setup failed: '.$e->getMessage());

            return false;
        }
    }

    protected function runMakeFilamentUser(string $panelId): bool
    {
        $exitCode = ArtisanSubprocess::run('make:filament-user', [
            '--panel' => $panelId,
        ]);

        if ($exitCode !== 0) {
            error('⚠️ make:filament-user failed.');

            return false;
        }

        note('✅ Filament user created.');

        return true;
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
            label: 'Which Filament panel should the user be created for?',
            options: $panels,
            default: $default,
        );
    }

    /**
     * @return class-string<Model&Authenticatable>
     */
    protected function resolveUserModel(string $panelId): string
    {
        $provider = Filament::getPanel($panelId)->auth()->getProvider();

        if (! $provider instanceof EloquentUserProvider) {
            throw new \RuntimeException("Panel [{$panelId}] does not use an Eloquent user provider.");
        }

        /** @var class-string<Model&Authenticatable> $model */
        $model = $provider->getModel();

        return $model;
    }
}
