<?php

namespace App\Support\Commercial;

use App\Contracts\DnsTxtResolver;
use App\Models\CommercialTenant;

class CustomDomainVerificationService
{
    public function __construct(private readonly DnsTxtResolver $dns) {}

    public function verify(CommercialTenant $tenant): bool
    {
        if (
            ! $tenant->custom_domain
            || ! $tenant->custom_domain_verification_token
            || ! $tenant->custom_domain_verification_expires_at?->isFuture()
        ) {
            return false;
        }

        $hostname = '_sirajganj-it-verification.'.$tenant->custom_domain;
        $expected = 'sirajganj-it-verification='.$tenant->custom_domain_verification_token;

        return in_array($expected, $this->dns->records($hostname), true);
    }
}
