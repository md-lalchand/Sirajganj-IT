<?php

namespace App\Contracts;

interface DnsTxtResolver
{
    /** @return list<string> */
    public function records(string $hostname): array;
}
