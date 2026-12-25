<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Sirajganj\CmsAddons\Models\Product;

class ProductController extends Controller
{
    public function create(): View
    {
        return view('admin.products.form', ['product' => new Product]);
    }

    public function store(Request $request): RedirectResponse
    {
        Product::create($this->validated($request));

        return redirect()->route('admin.dashboard')->with('success', 'নতুন item যোগ হয়েছে।');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('admin.dashboard')->with('success', 'Item update হয়েছে।');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orders()->exists()) {
            return back()->withErrors(['product' => 'এই item-এর order আছে, তাই delete করা যাবে না।']);
        }

        $product->delete();

        return back()->with('success', 'Item delete হয়েছে।');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::in(['service', 'software'])],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:12000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'is_active' => ['nullable', 'boolean'],
            'download' => [
                'nullable',
                'file',
                'mimes:zip,exe,msi,dmg,apk,pdf',
                'max:51200',
                Rule::requiredIf(
                    fn () => $request->input('type') === 'software'
                        && ! $product?->download_path
                ),
            ],
        ]);

        $slug = Str::slug($data['name']);
        $data['slug'] = $product && $product->name === $data['name']
            ? $product->slug
            : $slug.'-'.Str::lower(Str::random(5));
        $data['is_active'] = $request->boolean('is_active');

        if ($data['type'] === 'service') {
            $data['download_path'] = null;
            $data['download_filename'] = null;

            return $data;
        }

        if ($request->hasFile('download')) {
            $file = $request->file('download');
            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, ['zip', 'exe', 'msi', 'dmg', 'apk', 'pdf'], true)) {
                throw ValidationException::withMessages([
                    'download' => 'শুধু ZIP, EXE, MSI, DMG, APK বা PDF software file upload করা যাবে।',
                ]);
            }

            $path = Storage::disk('local')->putFileAs(
                'software',
                $file,
                Str::uuid().'.'.$extension,
            );

            if ($path === false) {
                throw ValidationException::withMessages(['download' => 'Private storage-এ software file রাখা যায়নি।']);
            }

            $data['download_path'] = $path;
            $data['download_filename'] = mb_substr(
                preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $file->getClientOriginalName()))) ?: 'software.'.$extension,
                0,
                255,
            );
        } else {
            $data['download_path'] = $product?->download_path;
            $data['download_filename'] = $product?->download_filename;
        }

        unset($data['download']);

        return $data;
    }
}
