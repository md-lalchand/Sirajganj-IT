<?php

use App\Providers\AppServiceProvider;

$providers = [
    AppServiceProvider::class,
];

$basePath = dirname(__DIR__);
$installedAddonsPath = $basePath.'/storage/app/private/cms-addons/installed.json';

if (is_file($installedAddonsPath)) {
    $installedAddons = json_decode(
        file_get_contents($installedAddonsPath),
        true,
        flags: JSON_THROW_ON_ERROR,
    );
    $autoload = require $basePath.'/vendor/autoload.php';
    $addonsPath = realpath($basePath.'/storage/app/private/cms-addons');

    if (! is_array($installedAddons) || $addonsPath === false) {
        throw new RuntimeException('The installed CMS add-on registry is invalid.');
    }

    foreach ($installedAddons as $addon) {
        if (
            ! is_array($addon)
            || ! is_string($addon['slug'] ?? null)
            || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $addon['slug'])
            || ! is_string($addon['version'] ?? null)
            || ! preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $addon['version'])
            || ! is_array($addon['autoload'] ?? null)
        ) {
            throw new RuntimeException('An installed CMS add-on registry entry is invalid.');
        }

        $addonRoot = realpath($addonsPath.'/'.$addon['slug'].'/'.$addon['version']);

        if ($addonRoot === false || ! str_starts_with($addonRoot, $addonsPath.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('An installed CMS add-on is missing or has an invalid path.');
        }

        foreach ($addon['autoload'] as $namespace => $directory) {
            if (
                ! is_string($namespace)
                || ! is_string($directory)
                || preg_match('/^(?:App|Illuminate|Laravel|Composer)\\\\/', $namespace)
                || str_starts_with($namespace, 'Sirajganj\\CmsAddons\\')
            ) {
                throw new RuntimeException('An installed CMS add-on has an invalid autoload mapping.');
            }

            $autoloadPath = realpath($addonRoot.'/'.$directory);

            if (
                ! preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\\\\){2,}$/', $namespace)
                || $autoloadPath === false
                || ! str_starts_with($autoloadPath, $addonRoot.DIRECTORY_SEPARATOR)
            ) {
                throw new RuntimeException('An installed CMS add-on has an invalid autoload mapping.');
            }

            $autoload->addPsr4($namespace, $autoloadPath.DIRECTORY_SEPARATOR);
        }

        if (
            ! is_string($addon['provider'])
            || ! preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\\\\)+[A-Za-z_][A-Za-z0-9_]*$/', $addon['provider'])
            || ! class_exists($addon['provider'])
        ) {
            throw new RuntimeException('An installed CMS add-on provider could not be loaded.');
        }

        $providers[] = $addon['provider'];
    }
}

return $providers;
