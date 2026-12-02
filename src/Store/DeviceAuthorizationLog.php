<?php

declare(strict_types=1);

namespace PhpSso\Store;

/** The requests for a device code (RFC 8628) that came from each address, which the throttle counts. */
interface DeviceAuthorizationLog
{
    /**
     * When this address asked for a device code since the given time, oldest first.
     *
     * @return list<int>
     */
    public function times(string $ip, int $since): array;

    /** Notes a request, and forgets the ones at or before `$keepAfter`. */
    public function record(string $ip, int $at, int $keepAfter): void;
}
