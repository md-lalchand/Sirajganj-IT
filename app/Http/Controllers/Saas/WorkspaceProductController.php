<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\CommercialTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Sirajganj\CmsAddons\Models\Product;
use Sirajganj\CmsAddons\Support\TenantContext;

class WorkspaceProductController extends Controller
{
    public function index(Request $request, CommercialTenant $tenant): View
    {
        $this->authorizeMember($request, $tenant);

        return view('saas.products.index', [
            'tenant' => $tenant,
            'products' => Product::query()->latest('id')->paginate(20),
        ]);
    }

    public function create(Request $request, CommercialTenant $tenant): View
    {
        $this->authorizeMember($request, $tenant, true);

        return view('saas.products.form', ['tenant' => $tenant, 'product' => null]);
    }

    public function store(Request $request, CommercialTenant $tenant): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        $data = $this->validatedData($request);
        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);

        Product::query()->create($data);

        return redirect()->route('saas.workspace.products.index', $tenant)->with('success', 'Product created in this workspace.');
    }

    public function edit(Request $request, CommercialTenant $tenant, string $productSlug): View
    {
        $this->authorizeMember($request, $tenant, true);
        $product = Product::query()->where('slug', $productSlug)->firstOrFail();

        return view('saas.products.form', ['tenant' => $tenant, 'product' => $product]);
    }

    public function update(Request $request, CommercialTenant $tenant, string $productSlug): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        $product = Product::query()->where('slug', $productSlug)->firstOrFail();
        $data = $this->validatedData($request, $product);
        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        $product->update($data);

        return redirect()->route('saas.workspace.products.index', $tenant)->with('success', 'Product updated.');
    }

    public function destroy(Request $request, CommercialTenant $tenant, string $productSlug): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        Product::query()->where('slug', $productSlug)->firstOrFail()->delete();

        return back()->with('success', 'Product deleted from this workspace.');
    }

    private function authorizeMember(Request $request, CommercialTenant $tenant, bool $write = false): void
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        $member = $tenant->members()->whereKey($request->user()->id)->first();
        abort_unless($member, 403);
        if ($write) {
            abort_unless(in_array($member->pivot->role, ['owner', 'admin', 'editor'], true), 403);
        }
        abort_unless(in_array($tenant->status, ['trial', 'active'], true), 402);
        abort_if($tenant->status === 'trial' && $tenant->trial_ends_at?->isPast(), 402);
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        $requestedSlug = $request->input('slug') ?: $request->input('name');
        if (filled($requestedSlug)) {
            $request->merge(['slug' => Str::slug($requestedSlug)]);
        }

        $uniqueSlug = Rule::unique('cms_addon_products', 'slug')
            ->where(fn ($query) => $query->where('tenant_id', app(TenantContext::class)->id()));
        if ($product) {
            $uniqueSlug->ignore($product->id);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $uniqueSlug],
            'type' => ['required', 'in:software,service'],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
