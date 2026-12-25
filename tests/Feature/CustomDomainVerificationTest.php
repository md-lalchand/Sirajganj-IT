<?php

namespace Tests\Feature;

use App\Contracts\DnsTxtResolver;
use App\Http\Middleware\ResolveCommercialTenant;
use App\Models\CommercialPlan;
use App\Models\CommercialTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Sirajganj\CmsAddons\Support\TenantContext;
use Tests\TestCase;

class CustomDomainVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_owner_can_verify_custom_domain_with_dns_txt_proof(): void
    {
        config(['commercial.saas.enabled' => true, 'commercial.saas.root_domain' => 'platform.example.com']);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $plan = CommercialPlan::query()->where('slug', 'saas-growth')->firstOrFail();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'plan_id' => $plan->id,
            'name' => 'Domain Workspace',
            'slug' => 'domain-workspace',
            'status' => 'active',
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);

        $this->actingAs($owner)
            ->post(route('saas.workspace.domain.store', $tenant), ['custom_domain' => 'shop.example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('shop.example.com', $tenant->custom_domain);
        $this->assertNotNull($tenant->custom_domain_verification_token);
        $this->assertNull($tenant->custom_domain_verified_at);

        $expected = 'sirajganj-it-verification='.$tenant->custom_domain_verification_token;
        app()->instance(DnsTxtResolver::class, new class($expected) implements DnsTxtResolver
        {
            public function __construct(private readonly string $record) {}

            public function records(string $hostname): array
            {
                return [$this->record];
            }
        });

        $this->actingAs($owner)
            ->post(route('saas.workspace.domain.verify', $tenant))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($tenant->fresh()->custom_domain_verified_at);
    }

    public function test_missing_dns_proof_does_not_mark_domain_verified(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $plan = CommercialPlan::query()->where('slug', 'saas-growth')->firstOrFail();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'plan_id' => $plan->id,
            'name' => 'Unverified Workspace',
            'slug' => 'unverified-domain-workspace',
            'status' => 'active',
            'custom_domain' => 'unverified.example.com',
            'custom_domain_verification_token' => 'expected-token',
            'custom_domain_verification_expires_at' => now()->addHours(24),
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);
        app()->instance(DnsTxtResolver::class, new class implements DnsTxtResolver
        {
            public function records(string $hostname): array
            {
                return [];
            }
        });

        $this->actingAs($owner)
            ->post(route('saas.workspace.domain.verify', $tenant))
            ->assertRedirect()
            ->assertSessionHasErrors('custom_domain');

        $this->assertNull($tenant->fresh()->custom_domain_verified_at);
    }

    public function test_unverified_custom_domain_is_not_used_for_tenant_routing(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Unverified Host',
            'slug' => 'unverified-host',
            'status' => 'active',
            'custom_domain' => 'unverified-host.example.com',
        ]);

        $context = app(TenantContext::class);
        $middleware = app(ResolveCommercialTenant::class);
        $request = Request::create('https://unverified-host.example.com/');

        $middleware->handle($request, fn () => response('ok'));

        $this->assertNull($context->id());
    }

    public function test_non_member_cannot_manage_another_workspace_domain(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $other = User::factory()->create(['email_verified_at' => now()]);
        $plan = CommercialPlan::query()->where('slug', 'saas-growth')->firstOrFail();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'plan_id' => $plan->id,
            'name' => 'Private Domain Workspace',
            'slug' => 'private-domain-workspace',
            'status' => 'active',
        ]);

        $this->actingAs($other)
            ->get(route('saas.workspace.domain.index', $tenant))
            ->assertForbidden();
    }
}
