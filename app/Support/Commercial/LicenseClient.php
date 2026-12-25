<?php

namespace App\Support\Commercial;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class LicenseClient
{
    public function activate(string $licenseKey): array
    {
        $server = \r\trim((string) config('commercial.license.server_url'), '/');
        if (! \str_starts_with($server, 'https://') && app()->environment('production')) {
            throw new RuntimeException('The commercial license server must use HTTPS in production.');
        }
        if ($server === '') {
            throw new RuntimeException('Set COMMERCIAL_LICENSE_SERVER_URL before activating a license.');
        }

        $response = Http::acceptJson()->asJson()->timeout(15)->post($server.'/api/v1/commercial/licenses/activate', [
            'license_key' => $licenseKey,
            'instance_id' => $this->instanceId(),
            'domain' => (string) \parse_url((string) config('app.url'), PHP_URL_HOST),
        ]);

        if (! $response->successful() || ! $response->json('success')) {
            throw new RuntimeException((string) $response->json('message', 'The license server rejected this activation.'));
        }

        $envelope = $response->json();
        $this->assertValidEnvelope($envelope);
        Storage::disk('local')->put('commercial/license.json', \json_encode($envelope, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return $envelope['payload'];
    }

    public function current(): ?array
    {
        if (! Storage::disk('local')->exists('commercial/license.json')) {
            return null;
        }

        $envelope = \json_decode(Storage::disk('local')->get('commercial/license.json'), true);
        if (! \is_array($envelope)) {
            return null;
        }

        try {
            $this->assertValidEnvelope($envelope);

            return $envelope['payload'];
        } catch (RuntimeException) {
            return null;
        }
    }

    private function assertValidEnvelope(array $envelope): void
    {
        $payload = $envelope['payload'] ?? null;
        $signature = $envelope['signature'] ?? null;
        if (($envelope['algorithm'] ?? null) !== 'RS256') {
            throw new RuntimeException('The commercial license signature algorithm is not supported.');
        }
        $publicKey = config('commercial.license.public_key');

        if (! \is_array($payload) || ! \is_string($signature) || ! \is_string($publicKey) || \trim($publicKey) === '') {
            throw new RuntimeException('The signed license response is incomplete or the public key is not configured.');
        }

        $encoded = \r\trim(\strtr(\base64_encode(\json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $key = \openssl_pkey_get_public($publicKey);
        if ($key === false || \openssl_verify($encoded, \base64_decode($signature, true) ?: '', $key, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('The commercial license signature is invalid.');
        }

        $expectedDomain = strtolower((string) \parse_url((string) config('app.url'), PHP_URL_HOST));
        if (($payload['status'] ?? null) !== 'active'
            || ($payload['deployment_type'] ?? null) !== 'self_hosted'
            || ($payload['domain'] ?? null) !== $expectedDomain
            || ($payload['instance_id'] ?? null) !== $this->instanceId()
            || (filled($payload['expires_at'] ?? null) && now()->greaterThan(Carbon::parse($payload['expires_at'])))) {
            throw new RuntimeException('The commercial license is inactive, expired or bound to another installation.');
        }

        $issuedAt = Carbon::parse($payload['issued_at'] ?? '1970-01-01');
        if ($issuedAt->lt(now()->subDays((int) config('commercial.license.offline_grace_days', 7)))) {
            throw new RuntimeException('The cached license has exceeded its offline validation period. Connect to the license server to renew it.');
        }
    }

    private function instanceId(): string
    {
        $path = 'commercial/instance-id';
        $disk = Storage::disk('local');
        if ($disk->exists($path)) {
            $existing = \trim($disk->get($path));
            if (\preg_match('/^[a-f0-9-]{36}$/i', $existing)) {
                return $existing;
            }
        }

        $instanceId = (string) Str::uuid();
        $disk->put($path, $instanceId);

        return $instanceId;
    }
}
