<?php

namespace Sirajganj\CmsAddons\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Sirajganj\CmsAddons\Support\TenantContext;

trait BelongsToCommercialTenant
{
    protected static function bootBelongsToCommercialTenant(): void
    {
        static::addGlobalScope('commercial_tenant', function (Builder $builder): void {
            $model = $builder->getModel();
            if (! config('commercial.saas.enabled', false) || ! Schema::hasColumn($model->getTable(), 'tenant_id')) {
                return;
            }

            $tenantId = app(TenantContext::class)->id();
            $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
        });

        static::creating(function ($model): void {
            if (! config('commercial.saas.enabled', false) || ! Schema::hasColumn($model->getTable(), 'tenant_id')) {
                return;
            }

            $tenantId = app(TenantContext::class)->id();
            if ($tenantId !== null && $model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', $tenantId);
            }
        });
    }
}
