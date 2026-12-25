<?php

namespace App\Support\Commercial;

use App\Contracts\DnsTxtResolver;

class NativeDnsTxtResolver implements DnsTxtResolver
{
    public function records(string $hostname): array
    {
        if (! function_exists('dns_get_record')) {
            return [];
        }

        $records = @dns_get_record($hostname, DNS_TXT);
        if (! is_array($records)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (array $record): ?string => isset($record['txt']) && is_string($record['txt']) ? $record['txt'] : null,
            $records,
        )));
    }
}
