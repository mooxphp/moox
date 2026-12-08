<?php

declare(strict_types=1);

namespace Moox\Core\Installer\Support;

use Symfony\Component\Process\Process;

/**
 * Run Artisan in a fresh PHP process (new Laravel boot).
 *
 * Use after installers write panel/provider files that the current process
 * has not loaded yet (e.g. PluginInstaller → shield:generate).
 */
final class ArtisanSubprocess
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function run(
        string $command,
        array $parameters = [],
        ?string $workingDirectory = null,
        ?string $artisanPath = null,
    ): int {
        $process = new Process(
            self::buildCommand($command, $parameters, $artisanPath),
            $workingDirectory ?? base_path(),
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
    public static function buildCommand(
        string $command,
        array $parameters = [],
        ?string $artisanPath = null,
    ): array {
        $argv = [
            PHP_BINARY,
            $artisanPath ?? base_path('artisan'),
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
}
