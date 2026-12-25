<?php

namespace Tests\Feature;

use App\Support\Addons\AddonInstallException;
use App\Support\Addons\AddonPackageInstaller;
use App\Support\Addons\InstalledAddonRegistry;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AddonInstallationTest extends TestCase
{
    public function test_a_trusted_signed_addon_is_installed_privately(): void
    {
        [$archivePath, $publicKey, $workspace] = $this->signedArchive();
        config(['cms-addons.addons.public_key' => $publicKey]);
        $registryPath = storage_path('app/private/cms-addons/installed.json');
        $originalRegistry = is_file($registryPath) ? file_get_contents($registryPath) : null;
        $addonPath = storage_path('app/private/cms-addons/smoke-signed-addon');

        try {
            $addon = app(AddonPackageInstaller::class)->install($archivePath);

            $this->assertSame('smoke-signed-addon', $addon['slug']);
            $this->assertFileExists($addonPath.'/1.0.0/src/SmokeAddonServiceProvider.php');
            $this->assertStringContainsString('smoke-signed-addon', file_get_contents($registryPath));
        } finally {
            (new Filesystem)->deleteDirectory($addonPath);
            $this->restoreRegistry($registryPath, $originalRegistry);
            (new Filesystem)->deleteDirectory($workspace);
        }
    }

    public function test_an_unsigned_or_tampered_addon_is_not_installed(): void
    {
        [$archivePath, $publicKey, $workspace] = $this->signedArchive(tamperSignature: true);
        config(['cms-addons.addons.public_key' => $publicKey]);
        $registryPath = storage_path('app/private/cms-addons/installed.json');
        $originalRegistry = is_file($registryPath) ? file_get_contents($registryPath) : null;
        $addonPath = storage_path('app/private/cms-addons/smoke-signed-addon');

        try {
            try {
                app(AddonPackageInstaller::class)->install($archivePath);
                $this->fail('The installer accepted an invalid signature.');
            } catch (AddonInstallException $exception) {
                $this->assertStringContainsString('signature', $exception->getMessage());
            }

            $this->assertDirectoryDoesNotExist($addonPath);
            $this->assertSame($originalRegistry, is_file($registryPath) ? file_get_contents($registryPath) : null);
        } finally {
            (new Filesystem)->deleteDirectory($addonPath);
            $this->restoreRegistry($registryPath, $originalRegistry);
            (new Filesystem)->deleteDirectory($workspace);
        }
    }

    public function test_a_signed_update_can_be_rolled_back_without_losing_its_version_files(): void
    {
        [$firstArchive, $publicKey, $firstWorkspace, $signingKeys] = $this->signedArchive();
        [$secondArchive, , $secondWorkspace] = $this->signedArchive(version: '1.1.0', signingKeys: $signingKeys);
        config(['cms-addons.addons.public_key' => $publicKey]);
        $registryPath = storage_path('app/private/cms-addons/installed.json');
        $originalRegistry = is_file($registryPath) ? file_get_contents($registryPath) : null;
        $addonPath = storage_path('app/private/cms-addons/smoke-signed-addon');

        try {
            $installer = app(AddonPackageInstaller::class);
            $registry = app(InstalledAddonRegistry::class);

            $installer->install($firstArchive);
            $installer->update($secondArchive, 'smoke-signed-addon');

            $this->assertSame('1.1.0', $registry->find('smoke-signed-addon')['version']);
            $this->assertFileExists($addonPath.'/1.0.0/src/SmokeAddonServiceProvider.php');
            $this->assertFileExists($addonPath.'/1.1.0/src/SmokeAddonServiceProvider.php');

            try {
                $installer->update($firstArchive, 'smoke-signed-addon');
                $this->fail('The installer accepted an older add-on version as an update.');
            } catch (AddonInstallException $exception) {
                $this->assertStringContainsString('নতুন হতে হবে', $exception->getMessage());
            }

            $registry->activateVersion('smoke-signed-addon', '1.0.0');
            $this->assertSame('1.0.0', $registry->find('smoke-signed-addon')['version']);
        } finally {
            (new Filesystem)->deleteDirectory($addonPath);
            $this->restoreRegistry($registryPath, $originalRegistry);
            (new Filesystem)->deleteDirectory($firstWorkspace);
            (new Filesystem)->deleteDirectory($secondWorkspace);
        }
    }

    private function signedArchive(
        bool $tamperSignature = false,
        string $version = '1.0.0',
        ?array $signingKeys = null,
    ): array {
        $workspace = sys_get_temp_dir().'/cms-addon-test-'.bin2hex(random_bytes(8));

        if (! mkdir($workspace, 0700, true)) {
            throw new \RuntimeException('Unable to create add-on test workspace.');
        }

        $provider = <<<'PHP'
            <?php

            namespace SmokeAddon\Example;

            use Illuminate\Support\ServiceProvider;

            class SmokeAddonServiceProvider extends ServiceProvider
            {
                public function register(): void
                {
                    $this->app->instance('cms-addon-test-provider', 'loaded');
                }
            }
            PHP;
        if ($signingKeys === null) {
            $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
            $publicKey = $key === false ? false : openssl_pkey_get_details($key);

            if ($key === false || $publicKey === false || ! openssl_pkey_export($key, $privateKey)) {
                throw new \RuntimeException('Unable to create the add-on test signing key.');
            }

            $signingKeys = [$publicKey['key'], $privateKey];
        }

        $privateKey = $signingKeys[1];
        $manifest = [
            'name' => 'Smoke Signed Add-on',
            'slug' => 'smoke-signed-addon',
            'version' => $version,
            'provider' => 'SmokeAddon\\Example\\SmokeAddonServiceProvider',
            'autoload' => ['psr-4' => ['SmokeAddon\\Example\\' => 'src/']],
            'files' => ['src/SmokeAddonServiceProvider.php' => hash('sha256', $provider)],
        ];
        $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if (! openssl_sign($manifestJson, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Unable to sign the add-on test manifest.');
        }

        $signatureContents = $tamperSignature ? base64_encode('not-a-valid-signature') : base64_encode($signature);
        $archivePath = $workspace.'/smoke-addon.zip';
        $archiveBuilder = <<<'PHP'
            $archive = new PharData($argv[1], 0, null, Phar::ZIP);
            $archive->addFromString('addon.json', base64_decode($argv[2], true));
            $archive->addFromString('addon.sig', base64_decode($argv[3], true));
            $archive->addFromString('src/SmokeAddonServiceProvider.php', base64_decode($argv[4], true));
            PHP;
        $process = new Process([
            PHP_BINARY,
            '-d',
            'phar.readonly=0',
            '-r',
            $archiveBuilder,
            $archivePath,
            base64_encode($manifestJson),
            base64_encode($signatureContents),
            base64_encode($provider),
        ]);
        $process->mustRun();

        return [$archivePath, $signingKeys[0], $workspace, $signingKeys];
    }

    private function restoreRegistry(string $registryPath, string|false|null $originalRegistry): void
    {
        if ($originalRegistry === null) {
            if (is_file($registryPath)) {
                unlink($registryPath);
            }

            $directory = dirname($registryPath);
            @unlink($directory.'/installed.lock');
            @rmdir($directory);

            return;
        }

        file_put_contents($registryPath, $originalRegistry, LOCK_EX);
    }
}
