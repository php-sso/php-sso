<?php

declare(strict_types=1);

namespace PhpSso\OAuth;

use PhpSso\Store\DeviceAuthorizationLog;

/**
 * Limits how many device codes one address may ask for. A device app is usually a public client with no secret to get wrong, so the
 * limit on failed client authentication never stops it, and every request that is let through leaves a pending code in the database.
 * Every request counts, whatever it was.
 */
final class DeviceAuthorizationThrottle
{
    /** @param array{enabled?: bool, per_ip?: int, window_seconds?: int} $limits */
    public function __construct(private DeviceAuthorizationLog $log, private array $limits = [])
    {
    }

    /** Seconds until this address may ask again, or null when nothing stops it. */
    public function lockedFor(string $ip, ?int $now = null): ?int
    {
        $limits = $this->resolved();
        if (!$limits['enabled']) {
            return null;
        }
        $now ??= time();
        $times = $this->log->times($ip, $now - $limits['window_seconds']);
        if (count($times) < $limits['per_ip']) {
            return null;
        }

        return max(1, $times[count($times) - $limits['per_ip']] + $limits['window_seconds'] - $now);
    }

    public function record(string $ip, ?int $now = null): void
    {
        $limits = $this->resolved();
        if (!$limits['enabled']) {
            return;
        }
        $now ??= time();
        $this->log->record($ip, $now, $now - $limits['window_seconds']);
    }

    /** @return array{enabled: bool, per_ip: int, window_seconds: int} */
    private function resolved(): array
    {
        return [
            'enabled' => (bool) ($this->limits['enabled'] ?? true),
            'per_ip' => max(1, (int) ($this->limits['per_ip'] ?? 20)),
            'window_seconds' => max(60, (int) ($this->limits['window_seconds'] ?? 600)),
        ];
    }
}
