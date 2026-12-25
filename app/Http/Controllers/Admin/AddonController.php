<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Addons\AddonInstallException;
use App\Support\Addons\AddonPackageInstaller;
use App\Support\Addons\InstalledAddonRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AddonController extends Controller
{
    public function index(InstalledAddonRegistry $registry): View
    {
        return view('admin.addons.index', [
            'addons' => $registry->all(),
            'signingKeyConfigured' => trim((string) config('cms-addons.addons.public_key')) !== '',
        ]);
    }

    public function install(Request $request, AddonPackageInstaller $installer): RedirectResponse
    {
        $validated = $request->validate([
            'addon' => ['required', 'file', 'mimes:zip', 'max:10240'],
        ]);

        return $this->processArchive($validated['addon'], fn (string $path): array => $installer->install($path));
    }

    public function update(Request $request, string $slug, AddonPackageInstaller $installer): RedirectResponse
    {
        $validated = $request->validate([
            'addon' => ['required', 'file', 'mimes:zip', 'max:10240'],
        ]);

        return $this->processArchive($validated['addon'], fn (string $path): array => $installer->update($path, $slug));
    }

    public function rollback(string $slug, Request $request, InstalledAddonRegistry $registry): RedirectResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'regex:/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/'],
        ]);

        try {
            $registry->activateVersion($slug, $validated['version']);
        } catch (AddonInstallException $exception) {
            return back()->withErrors(['version' => $exception->getMessage()]);
        }

        return back()->with('success', "{$slug} version {$validated['version']} পরবর্তী application bootstrap-এ চালু হবে।");
    }

    public function destroy(string $slug, Request $request, InstalledAddonRegistry $registry): RedirectResponse
    {
        $validated = $request->validate([
            'confirm_slug' => ['required', 'string'],
        ]);

        if ($validated['confirm_slug'] !== $slug) {
            return back()->withErrors(['confirm_slug' => 'নিশ্চিত করতে add-on slug সঠিকভাবে লিখুন।']);
        }

        $directory = storage_path('app/private/cms-addons/'.$slug);
        $basePath = realpath(storage_path('app/private/cms-addons'));
        $addonPath = realpath($directory);
        $archivedPath = null;

        if ($addonPath !== false) {
            if ($basePath === false || ! str_starts_with($addonPath, $basePath.DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('The add-on directory is outside private add-on storage.');
            }

            $archivedPath = $basePath.'/.uninstalled-'.$slug.'-'.Str::uuid();

            if (! rename($addonPath, $archivedPath)) {
                throw new RuntimeException('Unable to archive the uninstalled add-on files.');
            }
        }

        try {
            $addon = $registry->uninstall($slug);
        } catch (AddonInstallException $exception) {
            if ($archivedPath !== null) {
                rename($archivedPath, $directory);
            }

            return back()->withErrors(['addon' => $exception->getMessage()]);
        }

        return back()->with('success', "{$addon['name']} uninstall হয়েছে। Code private archive-এ এবং database data অক্ষত রাখা হয়েছে।");
    }

    private function processArchive(mixed $upload, callable $install): RedirectResponse
    {
        $uploadPath = Storage::disk('local')->putFileAs(
            'cms-addons/uploads',
            $upload,
            'upload-'.Str::uuid().'.zip',
        );

        if ($uploadPath === false) {
            return back()->withErrors(['addon' => 'ZIP ফাইলটি private storage-এ সংরক্ষণ করা যায়নি।']);
        }

        try {
            $addon = $install(Storage::disk('local')->path($uploadPath));
        } catch (AddonInstallException $exception) {
            return back()->withErrors(['addon' => $exception->getMessage()]);
        } finally {
            Storage::disk('local')->delete($uploadPath);
        }

        return redirect()
            ->route('admin.addons.index')
            ->with('success', "{$addon['name']} version {$addon['version']} install/update হয়েছে। Add-on পরবর্তী application bootstrap থেকে চালু হবে।");
    }
}
