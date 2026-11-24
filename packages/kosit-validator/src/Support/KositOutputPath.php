<?php

declare(strict_types=1);

namespace Moox\KositValidator\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Resolves the KoSIT output directory on the configured disk and maps absolute paths back to disk-relative ones.
 */
final class KositOutputPath
{
    public static function disk(): string
    {
        $disk = config('kosit-validator.output.disk');

        return is_string($disk) && $disk !== '' ? $disk : 'local';
    }

    /**
     * Absolute filesystem path for KoSIT `-o` output (report XML/HTML), created if missing.
     *
     * @param  string|null  $subdirectory  Optional segment appended (e.g. `default/2026/01/15`).
     */
    public static function resolve(?string $subdirectory = null): string
    {
        $directory = trim((string) config('kosit-validator.output.directory', 'kosit-reports'), '/');

        if ($subdirectory !== null && trim($subdirectory) !== '') {
            $directory .= '/'.self::safeSegments($subdirectory);
        }

        $resolved = rtrim(Storage::disk(self::disk())->path($directory), '/\\');
        File::ensureDirectoryExists($resolved, 0775, recursive: true);

        return $resolved;
    }

    /**
     * A new, empty folder for one validation run inside `$parentDirectory`, created on disk. KoSIT names
     * its reports after the input file, so two runs of the same file in one folder would overwrite each other.
     */
    public static function runDirectory(string $parentDirectory): string
    {
        $directory = rtrim($parentDirectory, '/\\').'/'.Str::lower((string) Str::ulid());
        File::ensureDirectoryExists($directory, 0775, recursive: true);

        return $directory;
    }

    /**
     * Path relative to the output disk root, or null when the path is empty or not on that disk.
     */
    public static function relative(?string $absolutePath): ?string
    {
        if ($absolutePath === null || $absolutePath === '') {
            return null;
        }

        $root = rtrim(Storage::disk(self::disk())->path(''), '/\\').'/';

        return str_starts_with($absolutePath, $root) ? substr($absolutePath, strlen($root)) : null;
    }

    private static function safeSegments(string $subdirectory): string
    {
        $segments = explode('/', trim(str_replace('\\', '/', $subdirectory), '/'));

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidArgumentException(
                    'KoSIT output subdirectory must not contain empty or parent-path segments.'
                );
            }
        }

        return implode('/', $segments);
    }
}
