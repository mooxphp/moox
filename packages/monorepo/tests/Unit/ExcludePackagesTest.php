<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Moox\Monorepo\Actions\DiscoverPackagesAction;
use Moox\Monorepo\Contracts\GitHubClientInterface;
use Moox\Monorepo\DataTransferObjects\PackageInfo;

beforeEach(function () {
    $this->githubClient = Mockery::mock(GitHubClientInterface::class);
    $this->discovery = new DiscoverPackagesAction($this->githubClient);
});

it('excludes packages from the given exclude list', function () {
    $packages = Collection::make([
        new PackageInfo(name: 'core', path: 'packages', visibility: 'public'),
        new PackageInfo(name: 'press', path: 'packages', visibility: 'public'),
        new PackageInfo(name: 'jobs', path: 'packages', visibility: 'public'),
    ]);

    $filtered = $this->discovery->excludePackages($packages, ['press']);

    expect($filtered)->toHaveCount(2)
        ->and($filtered->pluck('name')->all())->toBe(['core', 'jobs']);
});

it('returns all packages when exclude list is empty', function () {
    $packages = Collection::make([
        new PackageInfo(name: 'press', path: 'packages', visibility: 'public'),
    ]);

    $filtered = $this->discovery->excludePackages($packages, []);

    expect($filtered)->toHaveCount(1)
        ->and($filtered->first()->name)->toBe('press');
});

it('normalizes excluded package names', function () {
    expect($this->discovery->normalizeExcludedPackageNames([' press ', '', 'core']))
        ->toBe(['press', 'core']);
});
