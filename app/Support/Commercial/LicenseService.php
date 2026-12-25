<?php

namespace App\Support\Commercial;

use App\Models\CommercialCustomer;
use App\Models\CommercialLicense;
use App\Models\CommercialLicenseActivation;
use App\Models\CommercialPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class LicenseService
{
    public function issue(CommercialCustomer $customer, CommercialPlan $plan, ?string $domain = null, ?\DateTimeInterface $expiresAt = null): array
    {
        if (! $plan->is_active || ! in_array($plan->deployment_type, ['self_hosted', 'both'], true)) {
            throw new RuntimeException('This plan cannot issue a self-hosted license.');
        }

        $plainKey = 'SIT-'.strtoupper(implode('-', str_split(Str::upper(Str::random(20)), 5)));
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => substr($plainKey, 0, 9),
            'deployment_type' => 'self_hosted',
            'status' => 'active',
            'licensed_domain' => $domain ? $this->normalizeDomain($domain) : null,
            'max_activations' => (int) data_get($plan->limits, 'activations', 1),
            'starts_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        return ['license' => $license, 'license_key' => $plainKey];
    }

    public function activate(string $plainKey, string $instanceId, string $domain): array
    {
        $normalizedDomain = $this->normalizeDomain($domain);
        $keyHash = hash('sha256', strtoupper(trim($plainKey)));

        return DB::transaction(function () use ($keyHash, $instanceId, $normalizedDomain): array {
            $license = CommercialLicense::query()->where('key_hash', $keyHash)->lockForUpdate()->first();

            if (! $license || $license->status !== 'active' || $license->revoked_at || ($license->starts_at && $license->starts_at->isFuture()) || ($license->expires_at && $license->expires_at->isPast())) {
                throw new RuntimeException('License is invalid, inactive or expired.');
            }

            if ($license->licensed_domain && ! hash_equals($license->licensed_domain, $normalizedDomain)) {
                throw new RuntimeException('This license is bound to a different domain.');
            }
            if (! $license->licensed_domain) {
                $license->forceFill(['licensed_domain' => $normalizedDomain])->save();
            }

            $activation = $license->activations()->where('instance_id', $instanceId)->first();
            if (! $activation) {
                $activeCount = $license->activations()->whereNull('deactivated_at')->count();
                if ($activeCount >= $license->max_activations) {
                    throw new RuntimeException('Activation limit reached. Deactivate another installation first.');
                }
                $activation = new CommercialLicenseActivation([
                    'instance_id' => $instanceId,
                    'domain' => $normalizedDomain,
                    'activated_at' => now(),
                ]);
                $license->activations()->save($activation);
            } elseif ($activation->deactivated_at) {
                $activeCount = $license->activations()
                    ->whereNull('deactivated_at')
                    ->where('id', '!=', $activation->id)
                    ->count();
                if ($activeCount >= $license->max_activations) {
                    throw new RuntimeException('Activation limit reached. Deactivate another installation first.');
                }
                $activation->forceFill(['domain' => $normalizedDomain, 'activated_at' => now(), 'deactivated_at' => null])->save();
            } else {
                $activation->forceFill(['domain' => $normalizedDomain])->save();
            }

            $activation->forceFill(['last_seen_at' => now()])->save();
            $license->forceFill(['last_validated_at' => now()])->save();

            return $this->signedPayload($license, $activation);
        });
    }

    public function deactivate(string $plainKey, string $instanceId): void
    {
        $keyHash = hash('sha256', strtoupper(trim($plainKey)));
        $license = CommercialLicense::query()->where('key_hash', $keyHash)->firstOrFail();
        $license->activations()->where('instance_id', $instanceId)->whereNull('deactivated_at')->update(['deactivated_at' => now()]);
    }

    public function revoke(CommercialLicense $license, int $actorUserId, string $reason): void
    {
        DB::transaction(function () use ($license, $actorUserId, $reason): void {
            $locked = CommercialLicense::query()->whereKey($license->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'revoked' || $locked->revoked_at !== null) {
                throw new RuntimeException('This license is already revoked.');
            }

            $locked->forceFill(['status' => 'revoked', 'revoked_at' => now()])->save();
            $locked->activations()->whereNull('deactivated_at')->update(['deactivated_at' => now()]);
            $locked->events()->create([
                'actor_user_id' => $actorUserId,
                'action' => 'admin_revoked',
                'reason' => $reason,
            ]);
        });
    }

    private function signedPayload(CommercialLicense $license, CommercialLicenseActivation $activation): array
    {
        $privateKey = config('commercial.license.private_key');
        if (! is_string($privateKey) || trim($privateKey) === '') {
            throw new RuntimeException('The commercial license signing key is not configured.');
        }

        $payload = [
            'license_id' => $license->getKey(),
            'status' => $license->status,
            'deployment_type' => $license->deployment_type,
            'domain' => $activation->domain,
            'instance_id' => $activation->instance_id,
            'features' => $license->plan?->features ?? [],
            'issued_at' => now()->toIso8601String(),
            'expires_at' => $license->expires_at?->toIso8601String(),
        ];
        $encoded = rtrim(strtr(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $key = openssl_pkey_get_private($privateKey);
        if ($key === false || ! openssl_sign($encoded, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('The commercial license signing key could not sign the activation.');
        }

        return ['payload' => $payload, 'signature' => base64_encode($signature), 'algorithm' => 'RS256'];
    }

    private function normalizeDomain(string $domain): string
    {
        $host = parse_url(str_contains($domain, '://') ? $domain : 'https://'.$domain, PHP_URL_HOST);
        $host = strtolower(rtrim((string) $host, '.'));
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) || ! preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)) {
            throw new RuntimeException('A valid public domain is required for license activation.');
        }

        return $host;
    }
}
