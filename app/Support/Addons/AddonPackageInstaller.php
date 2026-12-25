<?php

namespace App\Support\Addons;

use Illuminate\Support\Facades\File;
use JsonException;
use PharData;
use PharException;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use UnexpectedValueException;

class AddonPackageInstaller
{
    private const MAX_FILES = 300;

    private const MAX_UNCOMPRESSED_BYTES = 25_000_000;

    public function __construct(private readonly InstalledAddonRegistry $registry) {}

    public function install(string $archivePath): array
    {
        return $this->installPackage($archivePath);
    }

    public function update(string $archivePath, string $slug): array
    {
        return $this->installPackage($archivePath, $slug);
    }

    private function installPackage(string $archivePath, ?string $expectedSlug = null): array
    {
        $publicKey = config('cms-addons.addons.public_key');

        if (! is_string($publicKey) || trim($publicKey) === '') {
            throw new AddonInstallException('CMS_ADDON_PUBLIC_KEY configure না করা পর্যন্ত add-on install করা যাবে না।');
        }

        try {
            $archive = new PharData($archivePath);
        } catch (UnexpectedValueException|PharException $exception) {
            throw new AddonInstallException('ZIP archive পড়া যায়নি।', previous: $exception);
        }

        $prefix = 'phar://'.realpath($archivePath).DIRECTORY_SEPARATOR;
        $entries = [];
        $caseFoldedPaths = [];
        $totalBytes = 0;

        try {
            foreach (new RecursiveIteratorIterator($archive, RecursiveIteratorIterator::SELF_FIRST) as $entry) {
                if (! $entry instanceof SplFileInfo) {
                    throw new AddonInstallException('ZIP archive-এ অসমর্থিত entry আছে।');
                }

                $entryPath = $entry->getPathname();

                if (! str_starts_with($entryPath, $prefix)) {
                    throw new AddonInstallException('ZIP archive-এ invalid file path আছে।');
                }

                $relativePath = rtrim(substr($entryPath, strlen($prefix)), '/');
                $this->validatePath($relativePath);
                $foldedPath = strtolower($relativePath);

                if (isset($caseFoldedPaths[$foldedPath])) {
                    throw new AddonInstallException('ZIP archive-এ duplicate file path আছে।');
                }

                $caseFoldedPaths[$foldedPath] = true;

                if ($entry->isDir()) {
                    continue;
                }

                if ($entry->isLink()) {
                    throw new AddonInstallException('ZIP archive-এ symbolic link রাখা যাবে না।');
                }

                if (count($entries) >= self::MAX_FILES) {
                    throw new AddonInstallException('ZIP archive-এ অনুমোদিত file সংখ্যার চেয়ে বেশি আছে।');
                }

                $totalBytes += $entry->getSize();

                if ($totalBytes > self::MAX_UNCOMPRESSED_BYTES) {
                    throw new AddonInstallException('ZIP archive-এর মোট uncompressed size ২৫ MB-এর বেশি হতে পারবে না।');
                }

                $content = $entry->getContent();

                if (! is_string($content)) {
                    throw new AddonInstallException('ZIP archive-এর একটি file পড়া যায়নি।');
                }

                $entries[$relativePath] = $content;
            }
        } catch (PharException|UnexpectedValueException $exception) {
            throw new AddonInstallException('ZIP archive-এর content পড়া যায়নি।', previous: $exception);
        }

        if (! isset($entries['addon.json'], $entries['addon.sig'])) {
            throw new AddonInstallException('ZIP-এ root directory-তে addon.json এবং addon.sig থাকতে হবে।');
        }

        $manifestJson = $entries['addon.json'];
        $signatureText = trim($entries['addon.sig']);

        if (strlen($manifestJson) > 100_000 || strlen($signatureText) > 4096) {
            throw new AddonInstallException('Add-on manifest অথবা signature অনুমোদিত size-এর চেয়ে বড়।');
        }

        $signature = base64_decode($signatureText, true);

        try {
            $manifest = json_decode($manifestJson, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new AddonInstallException('Add-on manifest-এর JSON format সঠিক নয়।', previous: $exception);
        }

        if (
            ! is_array($manifest)
            || ! is_string($signature)
            || ! is_array($manifest['files'] ?? null)
            || ! is_array($manifest['autoload']['psr-4'] ?? null)
        ) {
            throw new AddonInstallException('Add-on manifest-এর format সঠিক নয়।');
        }

        $key = openssl_pkey_get_public($publicKey);

        if ($key === false || openssl_verify($manifestJson, $signature, $key, OPENSSL_ALGO_SHA256) !== 1) {
            throw new AddonInstallException('Add-on-এর trusted signature যাচাই করা যায়নি।');
        }

        $this->validateManifest($manifest, $entries);

        $slug = $manifest['slug'];
        $version = $manifest['version'];
        $addon = [
            'slug' => $slug,
            'name' => $manifest['name'],
            'version' => $version,
            'provider' => $manifest['provider'],
            'autoload' => $manifest['autoload']['psr-4'],
        ];
        $currentAddon = $this->registry->find($slug);

        if ($expectedSlug === null && $currentAddon !== null) {
            throw new AddonInstallException('এই add-on আগে থেকেই install করা আছে।');
        }

        if ($expectedSlug !== null) {
            if ($expectedSlug !== $slug || $currentAddon === null) {
                throw new AddonInstallException('Update ZIP-টি নির্বাচিত installed add-on-এর নয়।');
            }

            if (! version_compare($version, $currentAddon['version'], '>')) {
                throw new AddonInstallException('Update-এর version বর্তমান version-এর চেয়ে নতুন হতে হবে।');
            }
        }

        $basePath = storage_path('app/private/cms-addons');
        $stagingPath = $basePath.'/.staging-'.bin2hex(random_bytes(12));
        $destinationPath = $basePath.'/'.$slug.'/'.$version;
        $moved = false;
        $registered = false;

        try {
            if (! mkdir($stagingPath, 0750, true)) {
                throw new RuntimeException('Unable to create the add-on staging directory.');
            }

            foreach ($entries as $relativePath => $contents) {
                if ($relativePath === 'addon.sig') {
                    continue;
                }

                $targetPath = $stagingPath.'/'.$relativePath;
                $targetDirectory = dirname($targetPath);

                if (! is_dir($targetDirectory) && ! mkdir($targetDirectory, 0750, true) && ! is_dir($targetDirectory)) {
                    throw new RuntimeException('Unable to create an add-on directory.');
                }

                if (file_put_contents($targetPath, $contents, LOCK_EX) === false) {
                    throw new RuntimeException('Unable to write an add-on file.');
                }

                chmod($targetPath, 0640);
            }

            $destinationDirectory = dirname($destinationPath);

            if (! is_dir($destinationDirectory) && ! mkdir($destinationDirectory, 0750, true) && ! is_dir($destinationDirectory)) {
                throw new RuntimeException('Unable to create the add-on install directory.');
            }

            if (file_exists($destinationPath) || ! rename($stagingPath, $destinationPath)) {
                throw new AddonInstallException('এই add-on version আগে থেকেই install করা আছে।');
            }

            $moved = true;
            if ($currentAddon === null) {
                $this->registry->register($addon);
            } else {
                $this->registry->replace($addon, $currentAddon['version']);
            }

            $registered = true;
        } finally {
            if (is_dir($stagingPath)) {
                File::deleteDirectory($stagingPath);
            }

            if ($moved && ! $registered) {
                File::deleteDirectory($destinationPath);
            }
        }

        return $addon;
    }

    private function validateManifest(array $manifest, array $entries): void
    {
        $allowedKeys = ['name', 'slug', 'version', 'provider', 'autoload', 'files'];

        if (array_diff(array_keys($manifest), $allowedKeys) !== []) {
            throw new AddonInstallException('Add-on manifest-এ অচেনা field আছে।');
        }

        if (
            ! is_string($manifest['slug'] ?? null)
            || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $manifest['slug'])
            || ! is_string($manifest['version'] ?? null)
            || ! preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $manifest['version'])
            || ! is_string($manifest['name'] ?? null)
            || trim($manifest['name']) === ''
            || strlen($manifest['name']) > 120
            || strlen($manifest['version']) > 80
            || ! is_string($manifest['provider'] ?? null)
            || ! preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\\\\)+[A-Za-z_][A-Za-z0-9_]*$/', $manifest['provider'])
        ) {
            throw new AddonInstallException('Add-on-এর name, slug, version অথবা provider সঠিক নয়।');
        }

        $fileHashes = $manifest['files'];

        if ($fileHashes === [] || count($fileHashes) !== count($entries) - 2) {
            throw new AddonInstallException('Manifest-এ ZIP-এর সব file-এর hash থাকতে হবে।');
        }

        foreach ($fileHashes as $path => $hash) {
            $this->validatePath($path);

            if (
                in_array($path, ['addon.json', 'addon.sig'], true)
                || ! is_string($hash)
                || ! preg_match('/^[a-f0-9]{64}$/', $hash)
                || ! isset($entries[$path])
                || ! hash_equals($hash, hash('sha256', $entries[$path]))
            ) {
                throw new AddonInstallException('ZIP-এর file hash manifest-এর সাথে মেলেনি।');
            }
        }

        foreach (array_keys($entries) as $path) {
            if (! in_array($path, ['addon.json', 'addon.sig'], true) && ! array_key_exists($path, $fileHashes)) {
                throw new AddonInstallException('ZIP-এ manifest-এ না থাকা file আছে।');
            }
        }

        $psr4 = $manifest['autoload']['psr-4'] ?? null;

        if (
            $psr4 === []
            || ! is_array($psr4)
            || array_diff(array_keys($manifest['autoload']), ['psr-4']) !== []
        ) {
            throw new AddonInstallException('Manifest-এ PSR-4 autoload mapping দিতে হবে।');
        }

        $providerHasMapping = false;

        foreach ($psr4 as $namespace => $directory) {
            $this->validatePath($directory);

            if (
                ! is_string($namespace)
                || ! preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\\\\){2,}$/', $namespace)
                || ! is_string($directory)
                || ! str_ends_with($directory, '/')
                || preg_match('/^(?:App|Illuminate|Laravel|Composer)\\\\/', $namespace)
                || str_starts_with($namespace, 'Sirajganj\\CmsAddons\\')
            ) {
                throw new AddonInstallException('PSR-4 autoload mapping সঠিক নয়।');
            }

            $providerRelativePath = $directory.str_replace('\\', '/', substr($manifest['provider'], strlen($namespace))).'.php';

            if (str_starts_with($manifest['provider'], $namespace) && isset($fileHashes[$providerRelativePath])) {
                $providerHasMapping = true;
            }
        }

        if (! $providerHasMapping) {
            throw new AddonInstallException('Provider class-এর PHP file autoload mapping-এ পাওয়া যায়নি।');
        }
    }

    private function validatePath(mixed $path): void
    {
        if (
            ! is_string($path)
            || $path === ''
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || ! preg_match('~^[A-Za-z0-9._/-]+$~', $path)
        ) {
            throw new AddonInstallException('ZIP-এ নিরাপদ নয় এমন file path আছে।');
        }

        foreach (explode('/', rtrim($path, '/')) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                throw new AddonInstallException('ZIP-এ নিরাপদ নয় এমন file path আছে।');
            }
        }
    }
}
