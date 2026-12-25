<?php

namespace App\Support\Addons;

use Illuminate\Support\Str;
use RuntimeException;

class InstalledAddonRegistry
{
    public function all(): array
    {
        $path = $this->registryPath();

        if (! is_file($path)) {
            return [];
        }

        $addons = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($addons)) {
            throw new RuntimeException('The installed CMS add-on registry is invalid.');
        }

        return $addons;
    }

    public function find(string $slug): ?array
    {
        foreach ($this->all() as $addon) {
            if (($addon['slug'] ?? null) === $slug) {
                return $addon;
            }
        }

        return null;
    }

    public function register(array $addon): void
    {
        $this->mutate(function (array &$addons) use ($addon): void {
            $this->assertNoConflicts($addons, $addon);
            $addon['versions'] = [$addon['version'] => $this->versionMetadata($addon)];
            $addons[] = $addon;
        });
    }

    public function replace(array $addon, string $expectedVersion): void
    {
        $this->mutate(function (array &$addons) use ($addon, $expectedVersion): void {
            $index = null;

            foreach ($addons as $key => $installed) {
                if (($installed['slug'] ?? null) === $addon['slug']) {
                    $index = $key;
                    break;
                }
            }

            if ($index === null || ($addons[$index]['version'] ?? null) !== $expectedVersion) {
                throw new AddonInstallException('Add-on registry পরিবর্তিত হয়েছে; আবার চেষ্টা করুন।');
            }

            $this->assertNoConflicts($addons, $addon, $addon['slug']);
            $current = $addons[$index];
            $versions = $current['versions'] ?? [
                $current['version'] => $this->versionMetadata($current),
            ];
            $versions[$addon['version']] = $this->versionMetadata($addon);
            $addon['versions'] = $versions;
            $addons[$index] = $addon;
        });
    }

    public function activateVersion(string $slug, string $version): void
    {
        $this->mutate(function (array &$addons) use ($slug, $version): void {
            foreach ($addons as &$addon) {
                if (($addon['slug'] ?? null) !== $slug) {
                    continue;
                }

                $versions = $addon['versions'] ?? [];
                $metadata = $versions[$version] ?? null;
                $versionPath = $this->addonVersionPath($slug, $version);

                if (! is_array($metadata) || $versionPath === false) {
                    throw new AddonInstallException('নির্বাচিত add-on version-এর ফাইল পাওয়া যায়নি।');
                }

                $addon['name'] = $metadata['name'];
                $addon['version'] = $version;
                $addon['provider'] = $metadata['provider'];
                $addon['autoload'] = $metadata['autoload'];

                return;
            }

            throw new AddonInstallException('Installed add-on পাওয়া যায়নি।');
        });
    }

    public function uninstall(string $slug): array
    {
        return $this->mutate(function (array &$addons) use ($slug): array {
            foreach ($addons as $index => $addon) {
                if (($addon['slug'] ?? null) === $slug) {
                    array_splice($addons, $index, 1);

                    return $addon;
                }
            }

            throw new AddonInstallException('Installed add-on পাওয়া যায়নি।');
        });
    }

    private function mutate(callable $mutation): mixed
    {
        $directory = dirname($this->registryPath());

        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create the CMS add-on registry directory.');
        }

        $lock = fopen($directory.'/installed.lock', 'c');

        if ($lock === false) {
            throw new RuntimeException('Unable to lock the CMS add-on registry.');
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the CMS add-on registry.');
            }

            $addons = $this->all();
            $result = $mutation($addons);
            $temporaryPath = $this->registryPath().'.'.Str::random(16).'.tmp';
            $encoded = json_encode($addons, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            if (file_put_contents($temporaryPath, $encoded, LOCK_EX) === false) {
                throw new RuntimeException('Unable to write the CMS add-on registry.');
            }

            chmod($temporaryPath, 0640);

            if (! rename($temporaryPath, $this->registryPath())) {
                unlink($temporaryPath);
                throw new RuntimeException('Unable to activate the installed CMS add-on.');
            }

            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function assertNoConflicts(array $addons, array $candidate, ?string $ignoreSlug = null): void
    {
        foreach ($addons as $installed) {
            if (($installed['slug'] ?? null) === $ignoreSlug) {
                continue;
            }

            if (($installed['slug'] ?? null) === $candidate['slug']) {
                throw new AddonInstallException('এই add-on আগে থেকেই install করা আছে।');
            }

            if (($installed['provider'] ?? null) === $candidate['provider']) {
                throw new AddonInstallException('এই provider class অন্য add-on ব্যবহার করছে।');
            }

            foreach (array_keys($candidate['autoload']) as $newNamespace) {
                foreach (array_keys($installed['autoload'] ?? []) as $installedNamespace) {
                    if (
                        str_starts_with($newNamespace, $installedNamespace)
                        || str_starts_with($installedNamespace, $newNamespace)
                    ) {
                        throw new AddonInstallException('এই add-on-এর PSR-4 namespace অন্য install করা add-on-এর সাথে মিলে যায়।');
                    }
                }
            }
        }
    }

    private function versionMetadata(array $addon): array
    {
        return [
            'name' => $addon['name'],
            'provider' => $addon['provider'],
            'autoload' => $addon['autoload'],
        ];
    }

    private function addonVersionPath(string $slug, string $version): string|false
    {
        if (
            ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
            || ! preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $version)
        ) {
            return false;
        }

        $root = realpath(storage_path('app/private/cms-addons'));
        $path = realpath(storage_path("app/private/cms-addons/{$slug}/{$version}"));

        if ($root === false || $path === false || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
            return false;
        }

        return $path;
    }

    private function registryPath(): string
    {
        return storage_path('app/private/cms-addons/installed.json');
    }
}
